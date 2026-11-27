import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import '../utils/stable_scan.dart';

class BarcodeScannerPage extends StatefulWidget {
  const BarcodeScannerPage({super.key});

  @override
  State<BarcodeScannerPage> createState() => _BarcodeScannerPageState();
}

class _BarcodeScannerPageState extends State<BarcodeScannerPage>
    with SingleTickerProviderStateMixin {
  final MobileScannerController controller = MobileScannerController(
    detectionSpeed: DetectionSpeed.normal,
    detectionTimeoutMs: 150,
    returnImage: false,
  );
  bool _hasPopped = false;
  final _stableScan = StableScan();
  int _scanMode = 0; // Auto, barcode, QR.
  String _scanStatus = 'Align one barcode or QR code inside the frame';
  late AnimationController _animationController;
  late Animation<double> _laserAnimation;

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(
      duration: const Duration(seconds: 2),
      vsync: this,
    )..repeat(reverse: true);

    _laserAnimation = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeInOut),
    );
  }

  @override
  void dispose() {
    _animationController.dispose();
    controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    const Color primaryColor = Color(0xFF34D399); // Emerald Green
    final Color overlayColor = Colors.black.withValues(alpha: 0.65);

    return Scaffold(
      backgroundColor: Colors.black,
      body: LayoutBuilder(
        builder: (context, scannerConstraints) {
          final width = scannerConstraints.maxWidth;
          final height = scannerConstraints.maxHeight;
          final scanAreaSize = (width * 0.72).clamp(0.0, height * 0.5);
          final scanWindow = Rect.fromLTWH(
            (width - scanAreaSize) / 2,
            ((height - scanAreaSize) / 2 - 40).clamp(
              0.0,
              height - scanAreaSize,
            ),
            scanAreaSize,
            scanAreaSize,
          );
          return Stack(
            children: [
              // 1. Full Screen Scanner
              MobileScanner(
                controller: controller,
                scanWindow: scanWindow,
                errorBuilder: (context, error) {
                  return Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(
                          Icons.camera_alt_outlined,
                          color: Colors.white,
                          size: 64,
                        ),
                        const SizedBox(height: 16),
                        Text(
                          'Camera error: ${error.errorCode}',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 16,
                          ),
                        ),
                        const SizedBox(height: 24),
                        ElevatedButton(
                          onPressed: () => Navigator.pop(context),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: primaryColor,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                          child: const Text(
                            'Go Back',
                            style: TextStyle(color: Colors.white),
                          ),
                        ),
                      ],
                    ),
                  );
                },
                onDetect: (BarcodeCapture capture) {
                  if (_hasPopped) return;
                  final codes =
                      capture.barcodes
                          .where((barcode) {
                            if (_scanMode == 1) {
                              return barcode.format != BarcodeFormat.qrCode;
                            }
                            if (_scanMode == 2) {
                              return barcode.format == BarcodeFormat.qrCode;
                            }
                            return true;
                          })
                          .map((barcode) => barcode.rawValue ?? '')
                          .toList();
                  final code = _stableScan.observe(codes, now: DateTime.now());
                  final uniqueCodes =
                      codes
                          .map((value) => value.trim())
                          .where((value) => value.isNotEmpty)
                          .toSet();
                  final status =
                      uniqueCodes.length > 1
                          ? 'Several codes detected. Keep only one inside the frame.'
                          : _stableScan.candidate != null
                          ? 'Reading: ${_stableScan.candidate} — hold steady'
                          : 'Align one barcode or QR code inside the frame';
                  if (mounted && status != _scanStatus) {
                    setState(() => _scanStatus = status);
                  }
                  if (code != null && mounted) {
                    _hasPopped = true;
                    HapticFeedback.mediumImpact();
                    controller.stop();
                    Navigator.pop(context, code);
                  }
                },
              ),

              // 2. Custom Scanner Overlay Viewport
              LayoutBuilder(
                builder: (context, constraints) {
                  final scanAreaSize = scanWindow.width;
                  final left = scanWindow.left;
                  final top = scanWindow.top;

                  return Stack(
                    children: [
                      // Top overlay
                      Positioned(
                        top: 0,
                        left: 0,
                        right: 0,
                        height: top,
                        child: Container(color: overlayColor),
                      ),
                      // Bottom overlay
                      Positioned(
                        top: top + scanAreaSize,
                        left: 0,
                        right: 0,
                        bottom: 0,
                        child: Container(color: overlayColor),
                      ),
                      // Left overlay
                      Positioned(
                        top: top,
                        left: 0,
                        width: left,
                        height: scanAreaSize,
                        child: Container(color: overlayColor),
                      ),
                      // Right overlay
                      Positioned(
                        top: top,
                        left: left + scanAreaSize,
                        right: 0,
                        height: scanAreaSize,
                        child: Container(color: overlayColor),
                      ),

                      // Scanning Frame Corner Decorators
                      Positioned(
                        top: top - 2,
                        left: left - 2,
                        child: _buildCorner(
                          top: true,
                          left: true,
                          color: primaryColor,
                        ),
                      ),
                      Positioned(
                        top: top - 2,
                        left: left + scanAreaSize - 22,
                        child: _buildCorner(
                          top: true,
                          left: false,
                          color: primaryColor,
                        ),
                      ),
                      Positioned(
                        top: top + scanAreaSize - 22,
                        left: left - 2,
                        child: _buildCorner(
                          top: false,
                          left: true,
                          color: primaryColor,
                        ),
                      ),
                      Positioned(
                        top: top + scanAreaSize - 22,
                        left: left + scanAreaSize - 22,
                        child: _buildCorner(
                          top: false,
                          left: false,
                          color: primaryColor,
                        ),
                      ),

                      // Animated glowing Laser line
                      AnimatedBuilder(
                        animation: _laserAnimation,
                        builder: (context, child) {
                          final laserY =
                              top + (scanAreaSize * _laserAnimation.value);
                          return Positioned(
                            top: laserY,
                            left: left + 10,
                            width: scanAreaSize - 20,
                            height: 3,
                            child: Container(
                              decoration: BoxDecoration(
                                color: primaryColor,
                                boxShadow: [
                                  BoxShadow(
                                    color: primaryColor.withValues(alpha: 0.85),
                                    blurRadius: 10,
                                    spreadRadius: 3,
                                  ),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                    ],
                  );
                },
              ),

              // 3. Header controls (Close button & instruction title)
              Positioned(
                top: MediaQuery.of(context).padding.top + 16,
                left: 16,
                right: 16,
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    IconButton(
                      icon: const Icon(
                        Icons.close,
                        color: Colors.white,
                        size: 28,
                      ),
                      onPressed: () => Navigator.pop(context),
                    ),
                    const Text(
                      'Barcode & QR Scanner',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: 20,
                        fontWeight: FontWeight.bold,
                        letterSpacing: 0.5,
                      ),
                    ),
                    const SizedBox(width: 48), // Balancing spacer
                  ],
                ),
              ),

              // 4. Floating Action controllers at the bottom (Flashlight / Switch Camera)
              Positioned(
                bottom: MediaQuery.of(context).padding.bottom + 48,
                left: 0,
                right: 0,
                child: Column(
                  children: [
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 24),
                      child: Text(
                        _scanStatus,
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          color: Colors.white70,
                          fontSize: 14,
                          fontWeight: FontWeight.w400,
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    SegmentedButton<int>(
                      segments: const [
                        ButtonSegment(value: 0, label: Text('Auto')),
                        ButtonSegment(value: 1, label: Text('Barcode')),
                        ButtonSegment(value: 2, label: Text('QR')),
                      ],
                      selected: {_scanMode},
                      style: SegmentedButton.styleFrom(
                        foregroundColor: Colors.white,
                        selectedForegroundColor: Colors.black,
                        selectedBackgroundColor: primaryColor,
                      ),
                      onSelectionChanged:
                          (selection) => setState(() {
                            _scanMode = selection.single;
                            _stableScan.reset();
                            _scanStatus = 'Align one code inside the frame';
                          }),
                    ),
                    const SizedBox(height: 16),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        // Torch button
                        ValueListenableBuilder<MobileScannerState>(
                          valueListenable: controller,
                          builder: (context, state, child) {
                            final isTorchOn = state.torchState == TorchState.on;
                            return FloatingActionButton(
                              heroTag: 'torch_btn',
                              onPressed: () => controller.toggleTorch(),
                              backgroundColor: Colors.white.withValues(
                                alpha: 0.15,
                              ),
                              elevation: 0,
                              child: Icon(
                                isTorchOn ? Icons.flash_on : Icons.flash_off,
                                color: isTorchOn ? primaryColor : Colors.white,
                              ),
                            );
                          },
                        ),
                        const SizedBox(width: 32),
                        // Switch Camera button
                        ValueListenableBuilder<MobileScannerState>(
                          valueListenable: controller,
                          builder: (context, state, child) {
                            return FloatingActionButton(
                              heroTag: 'camera_btn',
                              onPressed: () {
                                _stableScan.reset();
                                controller.switchCamera();
                              },
                              backgroundColor: Colors.white.withValues(
                                alpha: 0.15,
                              ),
                              elevation: 0,
                              child: const Icon(
                                Icons.flip_camera_ios,
                                color: Colors.white,
                              ),
                            );
                          },
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          );
        },
      ),
    );
  }

  Widget _buildCorner({
    required bool top,
    required bool left,
    required Color color,
  }) {
    return SizedBox(
      width: 24,
      height: 24,
      child: Stack(
        children: [
          Positioned(
            top: top ? 0 : null,
            bottom: top ? null : 0,
            left: left ? 0 : null,
            right: left ? null : 0,
            child: Container(
              width: 24,
              height: 4,
              decoration: BoxDecoration(
                color: color,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          ),
          Positioned(
            top: top ? 0 : null,
            bottom: top ? null : 0,
            left: left ? 0 : null,
            right: left ? null : 0,
            child: Container(
              width: 4,
              height: 24,
              decoration: BoxDecoration(
                color: color,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
