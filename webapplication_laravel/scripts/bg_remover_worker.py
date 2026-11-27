#!/usr/bin/env python3
"""
StockFlowKP AI Background Remover Worker
Uses rembg + Pillow to generate both:
1. Transparent PNG (--output-transparent)
2. White-background PNG (--output-white)
"""

import argparse
import json
import os
import sys
from pathlib import Path


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Remove image background using rembg and Pillow.")
    parser.add_argument("--input", required=True, help="Absolute path to input image (JPG/PNG/WebP)")
    parser.add_argument("--output-transparent", required=True, help="Absolute path for transparent PNG output")
    parser.add_argument("--output-white", required=True, help="Absolute path for white-background PNG output")
    parser.add_argument("--max-dim", type=int, default=2048, help="Maximum width/height to protect server memory")
    parser.add_argument("--model", default="u2netp", help="rembg model name (default: u2netp for fast CPU inference)")
    return parser.parse_args()


def remove_bg_with_scipy_pillow(img):
    """
    High-precision background remover using Pillow + NumPy + SciPy:
    1. Multi-segment perimeter sampling (32 border patches across top/bottom/left/right)
       so background walls, tables, and border-touching plants are all captured.
    2. Sobel edge-barrier detection so flood-fill stops cleanly at product boundaries
       while passing through marble veins, floor lines, and soft shadows.
    3. Connected-component salience filtering to discard disconnected background props
       (such as upper-background plant pots) while keeping the main product subject(s).
    4. Guided alpha feathering for smooth, natural anti-aliased edges.
    """
    import numpy as np
    from PIL import Image
    from scipy import ndimage

    rgba = np.asarray(img.convert("RGBA"), dtype=np.float32)
    rgb = rgba[:, :, :3]
    orig_alpha = rgba[:, :, 3]
    h, w, _ = rgb.shape

    # 1. Compute luminance and normalized Sobel edge magnitude
    lum = 0.299 * rgb[:, :, 0] + 0.587 * rgb[:, :, 1] + 0.114 * rgb[:, :, 2]
    smooth_lum = ndimage.gaussian_filter(lum, sigma=1.2)
    gx = ndimage.sobel(smooth_lum, axis=1)
    gy = ndimage.sobel(smooth_lum, axis=0)
    grad = np.hypot(gx, gy)
    grad_p90 = max(25.0, float(np.percentile(grad, 88)))
    strong_edge = grad > (grad_p90 * 0.72)

    # 2. Sample 32 perimeter patches around all 4 edges (top, bottom, left, right)
    bw = max(4, min(18, min(h, w) // 16))
    patches = []
    n_seg = 8
    for i in range(n_seg):
        x0, x1 = int(i * w / n_seg), int((i + 1) * w / n_seg)
        y0, y1 = int(i * h / n_seg), int((i + 1) * h / n_seg)
        patches.append(np.median(rgb[:bw, x0:x1, :].reshape(-1, 3), axis=0))         # Top edge
        patches.append(np.median(rgb[h - bw :, x0:x1, :].reshape(-1, 3), axis=0))    # Bottom edge
        patches.append(np.median(rgb[y0:y1, :bw, :].reshape(-1, 3), axis=0))         # Left edge
        patches.append(np.median(rgb[y0:y1, w - bw :, :].reshape(-1, 3), axis=0))    # Right edge

    # Also sample upper-background wall band (y = 5%..25% near left/right quarters)
    patches.append(np.median(rgb[int(h * 0.05):int(h * 0.28), :int(w * 0.22), :].reshape(-1, 3), axis=0))
    patches.append(np.median(rgb[int(h * 0.05):int(h * 0.28), int(w * 0.78):, :].reshape(-1, 3), axis=0))
    prototypes = np.array(patches, dtype=np.float32)

    # Compute minimum color distance from each pixel to any border prototype
    diff = rgb[:, :, None, :] - prototypes[None, None, :, :]
    dist = np.sqrt(np.sum(diff * diff, axis=-1))
    min_dist = np.min(dist, axis=-1)

    # Also compute local color smoothness (background walls/tables have low local RGB variance)
    local_mean = ndimage.uniform_filter(rgb, size=(9, 9, 1))
    local_dev = np.sqrt(np.sum((rgb - local_mean) ** 2, axis=-1))

    # 3. Candidate background: close to border prototypes AND not a strong product boundary edge
    low_thresh = 34.0
    high_thresh = 54.0
    chroma = np.max(rgb, axis=-1) - np.min(rgb, axis=-1)
    yy_grid = np.arange(h)[:, None]
    is_light_neutral = ((lum > 168.0) & (chroma < 38.0)) | ((yy_grid < h * 0.42) & (lum > 142.0) & (chroma < 24.0))

    candidate_bg = (
        (min_dist < low_thresh)
        | ((min_dist < high_thresh) & (~strong_edge) & (local_dev < 22.0))
        | (is_light_neutral & (~strong_edge) & (min_dist < 75.0))
    )

    # Protect strong interior product edges by slightly dilating strong edges
    edge_wall = ndimage.binary_dilation(strong_edge & (min_dist > 24.0) & (~((yy_grid < h * 0.42) & (lum > 142.0) & (chroma < 24.0))), iterations=1)
    walkable_bg = candidate_bg & (~edge_wall)

    # Seed from all 4 image borders
    border_seed = np.zeros((h, w), dtype=bool)
    border_seed[:3, :] = True
    border_seed[-3:, :] = True
    border_seed[:, :3] = True
    border_seed[:, -3:] = True

    labeled_bg, _ = ndimage.label(walkable_bg)
    seed_labels = np.unique(labeled_bg[border_seed & walkable_bg])
    seed_labels = seed_labels[seed_labels > 0]

    if seed_labels.size > 0:
        connected_bg = np.isin(labeled_bg, seed_labels)
        connected_bg = ndimage.binary_dilation(connected_bg, iterations=2) & (min_dist < high_thresh)
    else:
        connected_bg = min_dist < low_thresh

    fg_mask = ~connected_bg

    # 4. Break narrow shadow/vein bridges first BEFORE connected-component labeling
    fg_mask = ndimage.binary_opening(fg_mask, structure=np.ones((5, 5)))

    # 5. Connected-component salience filter:
    # Keep significant central foreground components; drop small specks or top-border/upper props
    comp_labels, num_comp = ndimage.label(fg_mask)
    if num_comp > 1:
        yy, xx = np.mgrid[0:h, 0:w]
        center_x, center_y = w * 0.5, h * 0.60
        scores = {}
        areas = {}
        mean_y_map = {}

        for cid in range(1, num_comp + 1):
            mask_c = comp_labels == cid
            area = int(np.sum(mask_c))
            areas[cid] = area
            if area < max(64, int(h * w * 0.002)):
                scores[cid] = 0.0
                continue
            cy = float(np.mean(yy[mask_c]))
            cx = float(np.mean(xx[mask_c]))
            mean_y_map[cid] = cy
            max_y_c = int(np.max(yy[mask_c]))

            # If an entire component sits in the upper 40% of the image, it is a background wall/shelf prop
            if max_y_c < h * 0.40:
                scores[cid] = 0.0
                continue

            dist_center = np.hypot((cx - center_x) / w, (cy - center_y) / h)
            centrality = max(0.15, 1.25 - dist_center * 1.4)
            scores[cid] = area * centrality

        max_score = max(scores.values()) if scores else 0.0
        max_area = max(areas.values()) if areas else 1
        keep_ids = []
        for cid, sc in scores.items():
            c_area = areas.get(cid, 0)
            c_cy = mean_y_map.get(cid, h)
            if c_area < max_area * 0.07:
                continue
            if c_cy < h * 0.40 and c_area < max_area * 0.30:
                continue
            if sc >= max_score * 0.16:
                keep_ids.append(cid)
        if keep_ids:
            fg_mask = np.isin(comp_labels, keep_ids)

    fg_mask = ndimage.binary_closing(fg_mask, structure=np.ones((5, 5)))
    fg_mask = ndimage.binary_fill_holes(fg_mask)

    # Fallback if mask became too small
    if float(np.mean(fg_mask)) < 0.03:
        fg_mask = min_dist > low_thresh
        fg_mask = ndimage.binary_fill_holes(fg_mask)

    # 6. Smooth anti-aliased alpha edge
    eroded = ndimage.binary_erosion(fg_mask, iterations=1)
    alpha = np.where(eroded, 1.0, np.where(fg_mask, 0.85, 0.0)).astype(np.float32)
    alpha = ndimage.gaussian_filter(alpha, sigma=0.9)
    alpha = np.clip((alpha - 0.12) / 0.88, 0.0, 1.0)

    final_alpha = np.minimum(orig_alpha, alpha * 255.0).astype(np.uint8)
    out_rgba = np.dstack([rgb.astype(np.uint8), final_alpha])
    return Image.fromarray(out_rgba, mode="RGBA")


def main() -> int:
    args = parse_args()

    input_path = Path(args.input)
    out_transparent = Path(args.output_transparent)
    out_white = Path(args.output_white)

    if not input_path.is_file():
        print(json.dumps({"ok": False, "error": "Input image file does not exist."}), file=sys.stderr)
        return 2

    try:
        from PIL import Image, ImageOps
    except ImportError as exc:
        print(
            json.dumps({
                "ok": False,
                "error": f"Missing Pillow dependency ({exc}).",
            }),
            file=sys.stderr,
        )
        return 3

    try:
        with Image.open(input_path) as raw_img:
            img = ImageOps.exif_transpose(raw_img).convert("RGBA")

        if img.width > args.max_dim or img.height > args.max_dim:
            img.thumbnail((args.max_dim, args.max_dim), Image.Resampling.LANCZOS)

        cutout = None
        engine_used = "rembg"

        try:
            from rembg import new_session, remove
            session = new_session(args.model)
            cutout = remove(img, session=session)
            if cutout.mode != "RGBA":
                cutout = cutout.convert("RGBA")
        except Exception:
            engine_used = "scipy-pillow"
            cutout = remove_bg_with_scipy_pillow(img)

        out_transparent.parent.mkdir(parents=True, exist_ok=True)
        out_white.parent.mkdir(parents=True, exist_ok=True)

        cutout.save(out_transparent, format="PNG", optimize=True)

        white_canvas = Image.new("RGBA", cutout.size, (255, 255, 255, 255))
        white_composited = Image.alpha_composite(white_canvas, cutout).convert("RGB")
        white_composited.save(out_white, format="PNG", optimize=True)

        print(
            json.dumps({
                "ok": True,
                "width": cutout.width,
                "height": cutout.height,
                "engine": engine_used,
            })
        )
        return 0
    except Exception as exc:
        for partial in (out_transparent, out_white):
            if partial.exists():
                try:
                    os.unlink(partial)
                except OSError:
                    pass
        print(json.dumps({"ok": False, "error": str(exc)}), file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())

