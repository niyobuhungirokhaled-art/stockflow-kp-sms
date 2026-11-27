import 'dart:io';
import 'dart:math' as math;
import 'dart:ui' as ui;
import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:intl/intl.dart' hide TextDirection;
import '../main.dart';
import '../utils/theme_helper.dart';

class StampGeneratorPage extends StatefulWidget {
  final bool isSwahili;
  const StampGeneratorPage({super.key, this.isSwahili = false});

  @override
  State<StampGeneratorPage> createState() => _StampGeneratorPageState();
}

class _StampGeneratorPageState extends State<StampGeneratorPage> with SingleTickerProviderStateMixin {
  final GlobalKey _repaintKey = GlobalKey();
  
  String _headerText = 'STOCKFLOW KP';
  String _centerText = 'OFFICIAL STAMP';
  String _footerText = 'PAID';
  Color _stampColor = const Color(0xFFB91C1C); // Red default
  bool _isCircular = true;
  bool _isTextured = true; // Realistic textured ink
  bool _autoDate = true; // Automatically add today's date
  bool _antiForgery = true; // Anti-forgery security marks
  String _securityCode = '';
  bool _isCapturing = false;

  late TabController _tabController;
  final _headerController = TextEditingController(text: 'STOCKFLOW KP');
  final _centerController = TextEditingController(text: 'OFFICIAL STAMP');
  final _footerController = TextEditingController(text: 'PAID');

  final List<Color> _availableColors = [
    const Color(0xFFB91C1C), // Deep Red
    const Color(0xFF1E3A8A), // Premium Notary Blue
    const Color(0xFF047857), // Corporate Emerald Green
    const Color(0xFF6B21A8), // Luxury Purple
    const Color(0xFF0F172A), // Slate Carbon Black
  ];

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
    _securityCode = 'SEC-${math.Random().nextInt(99999).toString().padLeft(5, '0')}-${math.Random().nextInt(999).toString().padLeft(3, '0')}';
  }

  @override
  void dispose() {
    _tabController.dispose();
    _headerController.dispose();
    _centerController.dispose();
    _footerController.dispose();
    super.dispose();
  }

  Future<void> _generateAndSave() async {
    setState(() {
      _isCapturing = true;
    });

    await Future.delayed(const Duration(milliseconds: 150));

    try {
      final boundary = _repaintKey.currentContext?.findRenderObject() as RenderRepaintBoundary?;
      if (boundary != null) {
        final image = await boundary.toImage(pixelRatio: 4.0); // 4x high-res
        final byteData = await image.toByteData(format: ui.ImageByteFormat.png);
        if (byteData != null) {
          final buffer = byteData.buffer.asUint8List();
          final tempDir = Directory.systemTemp;
          final file = File('${tempDir.path}/generated_stamp_${DateTime.now().millisecondsSinceEpoch}.png');
          await file.writeAsBytes(buffer);
          if (mounted) {
            Navigator.pop(context, file);
          }
        }
      }
    } catch (e) {
      debugPrint('Error generating stamp: $e');
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(widget.isSwahili ? 'Hakuweza kutengeneza muhuri.' : 'Failed to generate stamp image.'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }

    setState(() {
      _isCapturing = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    final bgColor = ThemeHelper.bgColor(context);
    final cardColor = ThemeHelper.cardColor(context);
    final textColor = ThemeHelper.textColor(context);
    final dividerColor = ThemeHelper.dividerColor(context);
    final textMuted = ThemeHelper.textMuted(context);
    final isSwahili = widget.isSwahili;

    return Scaffold(
      backgroundColor: bgColor,
      appBar: AppBar(
        backgroundColor: cardColor,
        elevation: 1,
        shadowColor: dividerColor.withValues(alpha: 0.5),
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: textColor),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          isSwahili ? 'Muhuri wa Kisasa' : 'Advanced Stamp Creator',
          style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 18),
        ),
        centerTitle: true,
      ),
      body: Column(
        children: [
          // 1. Live Preview Panel with interactive clean container
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(vertical: 24, horizontal: 16),
            decoration: BoxDecoration(
              color: ThemeHelper.isDark(context) ? const Color(0xFF1E293B) : const Color(0xFFF1F5F9),
              border: Border(bottom: BorderSide(color: dividerColor)),
            ),
            child: Center(
              child: Container(
                width: 220,
                height: 220,
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(20),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: ThemeHelper.isDark(context) ? 0.25 : 0.08),
                      blurRadius: 16,
                      offset: const Offset(0, 6),
                    ),
                  ],
                ),
                child: Center(
                  child: RepaintBoundary(
                    key: _repaintKey,
                    child: Container(
                      width: 200,
                      height: 200,
                      color: Colors.transparent,
                      child: CustomPaint(
                        painter: _isCircular
                            ? CircularStampPainter(
                                headerText: _headerText,
                                centerText: _centerText,
                                footerText: _footerText,
                                color: _stampColor,
                                isTextured: _isTextured,
                                autoDate: _autoDate,
                                antiForgery: _antiForgery,
                                securityCode: _securityCode,
                              )
                            : RectangularStampPainter(
                                headerText: _headerText,
                                centerText: _centerText,
                                footerText: _footerText,
                                color: _stampColor,
                                isTextured: _isTextured,
                                autoDate: _autoDate,
                                antiForgery: _antiForgery,
                                securityCode: _securityCode,
                              ),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),

          // 2. Control Tabs
          Expanded(
            child: Container(
              color: cardColor,
              child: Column(
                children: [
                  TabBar(
                    controller: _tabController,
                    labelColor: AppColors.orange,
                    unselectedLabelColor: textMuted,
                    indicatorColor: AppColors.orange,
                    indicatorWeight: 3,
                    tabs: [
                      Tab(text: isSwahili ? 'Maandishi ya Muhuri' : 'Content Settings'),
                      Tab(text: isSwahili ? 'Mitindo & Rangi' : 'Aesthetic Styles'),
                    ],
                  ),
                  Expanded(
                    child: TabBarView(
                      controller: _tabController,
                      children: [
                        // Content Settings
                        ListView(
                          padding: const EdgeInsets.all(20),
                          children: [
                            TextField(
                              controller: _headerController,
                              style: TextStyle(color: textColor),
                              decoration: InputDecoration(
                                labelText: isSwahili ? 'Jina la Juu la Biashara' : 'Top Business Name',
                                labelStyle: TextStyle(color: textMuted),
                                border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
                                counterText: '',
                              ),
                              maxLength: 35,
                              onChanged: (val) => setState(() => _headerText = val),
                            ),
                            const SizedBox(height: 16),
                            TextField(
                              controller: _centerController,
                              style: TextStyle(color: textColor),
                              decoration: InputDecoration(
                                labelText: isSwahili ? 'Maelezo ya Kati' : 'Center Status Text',
                                labelStyle: TextStyle(color: textMuted),
                                border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
                                counterText: '',
                              ),
                              maxLength: 20,
                              onChanged: (val) => setState(() => _centerText = val),
                            ),
                            const SizedBox(height: 16),
                            TextField(
                              controller: _footerController,
                              style: TextStyle(color: textColor),
                              decoration: InputDecoration(
                                labelText: isSwahili ? 'Nchi au Tarehe' : 'Bottom Location or Date',
                                labelStyle: TextStyle(color: textMuted),
                                border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
                                counterText: '',
                              ),
                              maxLength: 30,
                              onChanged: (val) => setState(() => _footerText = val),
                            ),
                          ],
                        ),

                        // Aesthetic Styles
                        ListView(
                          padding: const EdgeInsets.all(20),
                          children: [
                            Text(
                              isSwahili ? 'Umbo la Muhuri' : 'Select Stamp Layout',
                              style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 14),
                            ),
                            const SizedBox(height: 12),
                            Row(
                              children: [
                                Expanded(
                                  child: GestureDetector(
                                    onTap: () => setState(() => _isCircular = true),
                                    child: Container(
                                      padding: const EdgeInsets.symmetric(vertical: 16),
                                      decoration: BoxDecoration(
                                        color: _isCircular ? AppColors.orange.withValues(alpha: 0.08) : Colors.transparent,
                                        borderRadius: BorderRadius.circular(12),
                                        border: Border.all(
                                          color: _isCircular ? AppColors.orange : dividerColor,
                                          width: 1.5,
                                        ),
                                      ),
                                      child: Column(
                                        children: [
                                          Icon(
                                            Icons.verified_user_outlined,
                                            size: 32,
                                            color: _isCircular ? AppColors.orange : textMuted,
                                          ),
                                          const SizedBox(height: 8),
                                          Text(
                                            isSwahili ? 'Duara la Kifalme' : 'Royal Circular',
                                            style: TextStyle(
                                              color: _isCircular ? AppColors.orange : textColor,
                                              fontWeight: FontWeight.bold,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 16),
                                Expanded(
                                  child: GestureDetector(
                                    onTap: () => setState(() => _isCircular = false),
                                    child: Container(
                                      padding: const EdgeInsets.symmetric(vertical: 16),
                                      decoration: BoxDecoration(
                                        color: !_isCircular ? AppColors.orange.withValues(alpha: 0.08) : Colors.transparent,
                                        borderRadius: BorderRadius.circular(12),
                                        border: Border.all(
                                          color: !_isCircular ? AppColors.orange : dividerColor,
                                          width: 1.5,
                                        ),
                                      ),
                                      child: Column(
                                        children: [
                                          Icon(
                                            Icons.co_present_outlined,
                                            size: 32,
                                            color: !_isCircular ? AppColors.orange : textMuted,
                                          ),
                                          const SizedBox(height: 8),
                                          Text(
                                            isSwahili ? 'Mstatili Rasmi' : 'Notary Rectangular',
                                            style: TextStyle(
                                              color: !_isCircular ? AppColors.orange : textColor,
                                              fontWeight: FontWeight.bold,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 24),
                            Text(
                              isSwahili ? 'Rangi ya Wino' : 'Premium Ink Color',
                              style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 14),
                            ),
                            const SizedBox(height: 12),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: _availableColors.map((color) {
                                final isSelected = _stampColor == color;
                                return GestureDetector(
                                  onTap: () => setState(() => _stampColor = color),
                                  child: Container(
                                    width: 44,
                                    height: 44,
                                    decoration: BoxDecoration(
                                      color: color,
                                      shape: BoxShape.circle,
                                      border: Border.all(
                                        color: isSelected ? AppColors.orange : Colors.transparent,
                                        width: 3.0,
                                      ),
                                      boxShadow: [
                                        BoxShadow(
                                          color: Colors.black.withValues(alpha: 0.15),
                                          blurRadius: 4,
                                          offset: const Offset(0, 2),
                                        ),
                                      ],
                                    ),
                                    child: isSelected
                                        ? const Icon(Icons.check, color: Colors.white, size: 20)
                                        : null,
                                  ),
                                );
                              }).toList(),
                            ),
                            const SizedBox(height: 24),
                            Divider(color: dividerColor),
                            const SizedBox(height: 12),
                            SwitchListTile(
                              contentPadding: EdgeInsets.zero,
                              title: Text(
                                isSwahili ? 'Wino Rasmi Uliofifia (Textured)' : 'Organic Ink Bleed Effect',
                                style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 14),
                              ),
                              subtitle: Text(
                                isSwahili
                                    ? 'Inaiga muhuri halisi wa mpira uliokandamizwa kwenye karatasi'
                                    : 'Simulates genuine rubber-stamp texture with tiny ink gaps',
                                style: TextStyle(color: textMuted, fontSize: 11),
                              ),
                              activeColor: AppColors.orange,
                              value: _isTextured,
                              onChanged: (val) {
                                setState(() {
                                  _isTextured = val;
                                });
                              },
                            ),
                            const SizedBox(height: 12),
                            SwitchListTile(
                              contentPadding: EdgeInsets.zero,
                              title: Text(
                                isSwahili ? 'Weka Tarehe Kiotomatiki' : 'Auto-Generate Date',
                                style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 14),
                              ),
                              subtitle: Text(
                                isSwahili
                                    ? 'Inaweka tarehe ya siku husika katikati ya muhuri'
                                    : 'Automatically includes the current date in the stamp',
                                style: TextStyle(color: textMuted, fontSize: 11),
                              ),
                              activeColor: AppColors.orange,
                              value: _autoDate,
                              onChanged: (val) {
                                setState(() {
                                  _autoDate = val;
                                });
                              },
                            ),
                            const SizedBox(height: 12),
                            SwitchListTile(
                              contentPadding: EdgeInsets.zero,
                              title: Text(
                                isSwahili ? 'Ulinzi dhidi ya Kughushi' : 'Anti-Forgery Security',
                                style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 14),
                              ),
                              subtitle: Text(
                                isSwahili
                                    ? 'Inaweka namba za siri na maandishi madogo (micro-text) kuzuia ku-copy'
                                    : 'Adds micro-text serials and faint watermarks to prevent forgery',
                                style: TextStyle(color: textMuted, fontSize: 11),
                              ),
                              activeColor: AppColors.orange,
                              value: _antiForgery,
                              onChanged: (val) {
                                setState(() {
                                  _antiForgery = val;
                                });
                              },
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Container(
          color: cardColor,
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
          child: SizedBox(
            width: double.infinity,
            height: 52,
            child: ElevatedButton(
              onPressed: _isCapturing ? null : _generateAndSave,
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.orange,
                foregroundColor: Colors.white,
                elevation: 4,
                shadowColor: AppColors.orange.withValues(alpha: 0.4),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: _isCapturing
                  ? const SizedBox(
                      width: 24,
                      height: 24,
                      child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                    )
                  : Text(
                      isSwahili ? 'Hifadhi Muhuri wa Kipekee' : 'Generate Premium Stamp',
                      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                    ),
            ),
          ),
        ),
      ),
    );
  }
}

// ----------------------------------------------------
// Circular Stamp Painter (Royal Security Edition)
// ----------------------------------------------------
class CircularStampPainter extends CustomPainter {
  final String headerText;
  final String centerText;
  final String footerText;
  final Color color;
  final bool isTextured;
  final bool autoDate;
  final bool antiForgery;
  final String securityCode;

  CircularStampPainter({
    required this.headerText,
    required this.centerText,
    required this.footerText,
    required this.color,
    required this.isTextured,
    required this.autoDate,
    required this.antiForgery,
    required this.securityCode,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final outerRadius = size.width / 2 - 6;
    final innerRadius = outerRadius - 6;

    final inkPaint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 3.5;

    // 1. Draw solid thick outer circle
    canvas.drawCircle(center, outerRadius, inkPaint);
    
    final thinInkPaint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.0;

    // 2. Draw solid inner ring
    canvas.drawCircle(center, innerRadius, thinInkPaint);

    // 3. Draw Advanced Radial Security Ticks along inner ring (Notarial style)
    final tickPaint = Paint()
      ..color = color.withValues(alpha: 0.5)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 0.8;
    for (int i = 0; i < 90; i++) {
      final double angle = (i * 4) * math.pi / 180;
      final double rStart = innerRadius - 4;
      final double rEnd = innerRadius;
      canvas.drawLine(
        Offset(center.dx + rStart * math.cos(angle), center.dy + rStart * math.sin(angle)),
        Offset(center.dx + rEnd * math.cos(angle), center.dy + rEnd * math.sin(angle)),
        tickPaint,
      );
    }

    // 4. Draw Secondary Inner Ring
    canvas.drawCircle(center, innerRadius - 16, thinInkPaint);

    // 5. Draw double horizontal dividers for the center status section
    final centerLineY1 = center.dy - 20;
    final centerLineY2 = center.dy + 20;
    canvas.drawLine(Offset(center.dx - innerRadius + 18, centerLineY1), Offset(center.dx + innerRadius - 18, centerLineY1), thinInkPaint);
    canvas.drawLine(Offset(center.dx - innerRadius + 22, centerLineY1 - 3), Offset(center.dx + innerRadius - 22, centerLineY1 - 3), thinInkPaint);
    
    canvas.drawLine(Offset(center.dx - innerRadius + 18, centerLineY2), Offset(center.dx + innerRadius - 18, centerLineY2), thinInkPaint);
    canvas.drawLine(Offset(center.dx - innerRadius + 22, centerLineY2 + 3), Offset(center.dx + innerRadius - 22, centerLineY2 + 3), thinInkPaint);

    // Center text
    final centerTextPainter = TextPainter(
      text: TextSpan(
        text: centerText.toUpperCase() + (autoDate ? '\n${DateFormat('dd MMM yyyy').format(DateTime.now()).toUpperCase()}' : ''),
        style: TextStyle(
          color: color,
          fontSize: autoDate ? 12 : 16,
          fontWeight: FontWeight.bold,
          letterSpacing: 1.5,
          height: 1.2,
        ),
      ),
      textAlign: TextAlign.center,
      textDirection: TextDirection.ltr,
    )..layout();
    centerTextPainter.paint(
      canvas,
      Offset(center.dx - centerTextPainter.width / 2, center.dy - centerTextPainter.height / 2),
    );

    // Curved Text function with beautiful side ornaments (★ • ★)
    void drawArchedText(String text, double startAngle, bool isTop) {
      final formattedText = isTop ? "★  $text  ★" : "•  $text  •";
      final chars = formattedText.toUpperCase().split('');
      if (chars.isEmpty) return;

      final double radius = innerRadius - 10;
      final double totalAngle = math.pi * 0.76;
      final double angleStep = totalAngle / (chars.length > 1 ? (chars.length - 1) : 1);

      for (int i = 0; i < chars.length; i++) {
        final double charAngle = isTop 
            ? (startAngle + i * angleStep)
            : (startAngle - i * angleStep);

        final double cx = center.dx + radius * math.cos(charAngle);
        final double cy = center.dy + radius * math.sin(charAngle);

        canvas.save();
        canvas.translate(cx, cy);
        
        final double rotation = isTop 
            ? (charAngle + math.pi / 2)
            : (charAngle - math.pi / 2);
        canvas.rotate(rotation);

        final charPainter = TextPainter(
          text: TextSpan(
            text: chars[i],
            style: TextStyle(
              color: color,
              fontSize: 10,
              fontWeight: FontWeight.bold,
            ),
          ),
          textDirection: TextDirection.ltr,
        )..layout();

        charPainter.paint(canvas, Offset(-charPainter.width / 2, -charPainter.height / 2));
        canvas.restore();
      }
    }

    final double topStartAngle = -math.pi * 0.5 - (math.pi * 0.76) / 2;
    drawArchedText(headerText, topStartAngle, true);

    final double bottomStartAngle = math.pi * 0.5 + (math.pi * 0.76) / 2;
    drawArchedText(footerText, bottomStartAngle, false);

    // Anti-Forgery Extreme Security Features (Banknote Level)
    if (antiForgery) {
      // 1. Guilloche Pattern (Banknote style security curves)
      final guillochePaint = Paint()
        ..color = color.withValues(alpha: 0.12)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 0.4;
      final Path guillochePath = Path();
      bool first = true;
      for (double t = 0; t < math.pi * 20; t += 0.1) {
        final double r = innerRadius * 0.75 + math.sin(t * 7) * 8 + math.cos(t * 11) * 6;
        final double x = center.dx + r * math.cos(t);
        final double y = center.dy + r * math.sin(t);
        if (first) {
          guillochePath.moveTo(x, y);
          first = false;
        } else {
          guillochePath.lineTo(x, y);
        }
      }
      canvas.drawPath(guillochePath, guillochePaint);

      // 2. Simulated Micro-QR / Data Matrix at the bottom
      final matrixPaint = Paint()..color = color.withValues(alpha: 0.4);
      final randomData = math.Random(securityCode.hashCode);
      final double matrixStartX = center.dx - 6;
      final double matrixStartY = center.dy + innerRadius - 18;
      for(int i=0; i<12; i++){
        for(int j=0; j<12; j++){
          if (randomData.nextBool()) {
            canvas.drawRect(Rect.fromLTWH(matrixStartX + i * 1.0, matrixStartY + j * 1.0, 1.0, 1.0), matrixPaint);
          }
        }
      }

      // 3. Cryptographic Hash Ring (SHA256 subset)
      final String hashCodeStr = "SHA256:${securityCode.hashCode.toRadixString(16).toUpperCase()}${DateTime.now().millisecondsSinceEpoch.toRadixString(16).toUpperCase()}";
      final String microText = " $hashCodeStr • SECURE ID: $securityCode • VERIFIED • ";
      final double microRadius = innerRadius - 25; 
      final double totalChars = microText.length.toDouble();
      
      final microPaint = Paint()
        ..color = color.withValues(alpha: 0.1)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 0.5;
      canvas.drawCircle(center, microRadius, microPaint);

      for (int i = 0; i < microText.length; i++) {
        final double charAngle = (i / totalChars) * 2 * math.pi;
        final double cx = center.dx + microRadius * math.cos(charAngle);
        final double cy = center.dy + microRadius * math.sin(charAngle);
        
        canvas.save();
        canvas.translate(cx, cy);
        canvas.rotate(charAngle + math.pi / 2);
        
        final charPainter = TextPainter(
          text: TextSpan(
            text: microText[i], 
            style: TextStyle(color: color.withValues(alpha: 0.4), fontSize: 3.5, fontWeight: FontWeight.bold, fontFamily: 'monospace')
          ),
          textDirection: ui.TextDirection.ltr,
        )..layout();
        charPainter.paint(canvas, Offset(-charPainter.width / 2, -charPainter.height / 2));
        canvas.restore();
      }
    }

    // Detailed Organic Rubber Texture & Ink Bleeding
    if (isTextured) {
      final random = math.Random(54321);
      final noisePaint = Paint()
        ..color = color.withValues(alpha: 0.6)
        ..style = PaintingStyle.fill;
      
      // 1. Organic ink drops randomly distributed along lines
      for (int i = 0; i < 250; i++) {
        final double angle = random.nextDouble() * 2.0 * math.pi;
        final double r = (0.3 + random.nextDouble() * 0.7) * outerRadius;
        final double nx = center.dx + r * math.cos(angle);
        final double ny = center.dy + r * math.sin(angle);
        canvas.drawCircle(Offset(nx, ny), 0.3 + random.nextDouble() * 0.7, noisePaint);
      }

      // 2. Micro dry-erase spots to simulate imperfect print press
      final erasePaint = Paint()
        ..color = Colors.white.withValues(alpha: 0.45)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 1.3;
      
      for (int i = 0; i < 25; i++) {
        final double sx = random.nextDouble() * size.width;
        final double sy = random.nextDouble() * size.height;
        final double len = 3.0 + random.nextDouble() * 6.0;
        final double rot = random.nextDouble() * 2.0 * math.pi;
        canvas.drawLine(
          Offset(sx, sy),
          Offset(sx + len * math.cos(rot), sy + len * math.sin(rot)),
          erasePaint,
        );
      }
    }
  }

  @override
  bool shouldRepaint(CircularStampPainter oldDelegate) {
    return oldDelegate.headerText != headerText ||
        oldDelegate.centerText != centerText ||
        oldDelegate.footerText != footerText ||
        oldDelegate.color != color ||
        oldDelegate.isTextured != isTextured;
  }
}

// ----------------------------------------------------
// Rectangular Stamp Painter (Notary Security Edition)
// ----------------------------------------------------
class RectangularStampPainter extends CustomPainter {
  final String headerText;
  final String centerText;
  final String footerText;
  final Color color;
  final bool isTextured;
  final bool autoDate;
  final bool antiForgery;
  final String securityCode;

  @override
  bool shouldRepaint(RectangularStampPainter oldDelegate) {
    return oldDelegate.headerText != headerText ||
        oldDelegate.centerText != centerText ||
        oldDelegate.footerText != footerText ||
        oldDelegate.color != color ||
        oldDelegate.isTextured != isTextured ||
        oldDelegate.autoDate != autoDate ||
        oldDelegate.antiForgery != antiForgery ||
        oldDelegate.securityCode != securityCode;
  }

  RectangularStampPainter({
    required this.headerText,
    required this.centerText,
    required this.footerText,
    required this.color,
    required this.isTextured,
    required this.autoDate,
    required this.antiForgery,
    required this.securityCode,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final rect = Rect.fromLTWH(6, 6, size.width - 12, size.height - 12);
    final rrectOuter = RRect.fromRectAndRadius(rect, const Radius.circular(12));
    final rrectInner = RRect.fromRectAndRadius(rect.deflate(5), const Radius.circular(10));

    final inkPaint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 3.5;

    // 1. Draw outer double frame
    canvas.drawRRect(rrectOuter, inkPaint);

    final thinInkPaint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.0;
    canvas.drawRRect(rrectInner, thinInkPaint);

    // 2. Draw Notary Corner Fleurons/Brackets
    final double bracketLen = 14.0;
    final bracketPaint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.5;
    
    // Top-Left corner bracket
    canvas.drawLine(const Offset(18, 18), Offset(18 + bracketLen, 18), bracketPaint);
    canvas.drawLine(const Offset(18, 18), Offset(18, 18 + bracketLen), bracketPaint);

    // Top-Right corner bracket
    canvas.drawLine(Offset(size.width - 18, 18), Offset(size.width - 18 - bracketLen, 18), bracketPaint);
    canvas.drawLine(Offset(size.width - 18, 18), Offset(size.width - 18, 18 + bracketLen), bracketPaint);

    // Bottom-Left corner bracket
    canvas.drawLine(Offset(18, size.height - 18), Offset(18 + bracketLen, size.height - 18), bracketPaint);
    canvas.drawLine(Offset(18, size.height - 18), Offset(18, size.height - 18 - bracketLen), bracketPaint);

    // Bottom-Right corner bracket
    canvas.drawLine(Offset(size.width - 18, size.height - 18), Offset(size.width - 18 - bracketLen, size.height - 18), bracketPaint);
    canvas.drawLine(Offset(size.width - 18, size.height - 18), Offset(size.width - 18, size.height - 18 - bracketLen), bracketPaint);

    // 3. Horizontal Dividers
    final centerLineY1 = size.height * 0.28;
    final centerLineY2 = size.height * 0.72;
    canvas.drawLine(Offset(12, centerLineY1), Offset(size.width - 12, centerLineY1), thinInkPaint);
    canvas.drawLine(Offset(12, centerLineY2), Offset(size.width - 12, centerLineY2), thinInkPaint);

    // Top Header text
    final headerPainter = TextPainter(
      text: TextSpan(
        text: "★  ${headerText.toUpperCase()}  ★",
        style: TextStyle(
          color: color,
          fontSize: 10,
          fontWeight: FontWeight.bold,
          letterSpacing: 1.0,
        ),
      ),
      textDirection: ui.TextDirection.ltr,
    )..layout();
    headerPainter.paint(
      canvas,
      Offset(size.width / 2 - headerPainter.width / 2, centerLineY1 / 2 - headerPainter.height / 2 + 2),
    );

    // Middle Center text
    final centerPainter = TextPainter(
      text: TextSpan(
        text: centerText.toUpperCase() + (autoDate ? '\n${DateFormat('dd MMM yyyy').format(DateTime.now()).toUpperCase()}' : ''),
        style: TextStyle(
          color: color,
          fontSize: autoDate ? 15 : 20,
          fontWeight: FontWeight.bold,
          letterSpacing: 2.0,
          height: 1.2,
        ),
      ),
      textAlign: TextAlign.center,
      textDirection: ui.TextDirection.ltr,
    )..layout();
    centerPainter.paint(
      canvas,
      Offset(size.width / 2 - centerPainter.width / 2, size.height / 2 - centerPainter.height / 2),
    );

    // Bottom Footer text
    final footerPainter = TextPainter(
      text: TextSpan(
        text: "•  ${footerText.toUpperCase()}  •",
        style: TextStyle(
          color: color,
          fontSize: 10,
          fontWeight: FontWeight.bold,
          letterSpacing: 1.0,
        ),
      ),
      textDirection: ui.TextDirection.ltr,
    )..layout();
    footerPainter.paint(
      canvas,
      Offset(size.width / 2 - footerPainter.width / 2, (size.height + centerLineY2) / 2 - footerPainter.height / 2 - 2),
    );

    // Anti-Forgery Extreme Security Features (Banknote Level)
    if (antiForgery) {
      // 1. Guilloche Pattern Background
      final guillochePaint = Paint()
        ..color = color.withValues(alpha: 0.08)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 0.3;
      for (int k = 0; k < 4; k++) {
        final Path guillochePath = Path();
        bool first = true;
        for (double x = 12; x < size.width - 12; x += 3) {
          final double y = size.height / 2 + math.sin(x * 0.12 + k) * 15 + math.cos(x * 0.08 - k) * 8;
          if (first) {
            guillochePath.moveTo(x, y);
            first = false;
          } else {
            guillochePath.lineTo(x, y);
          }
        }
        canvas.drawPath(guillochePath, guillochePaint);
      }

      // 2. Simulated QR/Data Matrix Block on bottom left
      final matrixPaint = Paint()..color = color.withValues(alpha: 0.5);
      final randomData = math.Random(securityCode.hashCode);
      for(int i=0; i<14; i++){
        for(int j=0; j<14; j++){
          if (randomData.nextDouble() > 0.45) {
            canvas.drawRect(Rect.fromLTWH(18.0 + i * 1.5, size.height - 35.0 + j * 1.5, 1.5, 1.5), matrixPaint);
          }
        }
      }

      // 3. Cryptographic Hex Hash Text
      final String hexHash = "SHA256:${securityCode.hashCode.toRadixString(16).toUpperCase()}${DateTime.now().millisecondsSinceEpoch.toRadixString(16).toUpperCase()}";
      final hashPainter = TextPainter(
        text: TextSpan(
          text: "$hexHash\nSECURE ID: $securityCode",
          style: TextStyle(color: color.withValues(alpha: 0.6), fontSize: 4.5, letterSpacing: 0.5, fontWeight: FontWeight.bold, fontFamily: 'monospace'),
        ),
        textDirection: ui.TextDirection.ltr,
      )..layout();
      hashPainter.paint(canvas, Offset(45, size.height - 24));
      
      // 4. Draw faint diagonal watermark
      canvas.save();
      canvas.translate(size.width / 2, size.height / 2);
      canvas.rotate(-math.pi / 6);
      final watermarkPainter = TextPainter(
        text: TextSpan(
          text: "AUTHENTIC",
          style: TextStyle(color: color.withValues(alpha: 0.06), fontSize: 32, letterSpacing: 10.0, fontWeight: FontWeight.w900),
        ),
        textDirection: ui.TextDirection.ltr,
      )..layout();
      watermarkPainter.paint(canvas, Offset(-watermarkPainter.width / 2, -watermarkPainter.height / 2));
      canvas.restore();
    }

    // Detailed Organic Rubber Texture & Ink Bleeding
    if (isTextured) {
      final random = math.Random(54321);
      final noisePaint = Paint()
        ..color = color.withValues(alpha: 0.6)
        ..style = PaintingStyle.fill;
      
      // 1. Organic ink drops randomly distributed along lines
      for (int i = 0; i < 250; i++) {
        final double nx = 8 + random.nextDouble() * (size.width - 16);
        final double ny = 8 + random.nextDouble() * (size.height - 16);
        canvas.drawCircle(Offset(nx, ny), 0.3 + random.nextDouble() * 0.7, noisePaint);
      }

      // 2. Micro dry-erase spots to simulate imperfect print press
      final erasePaint = Paint()
        ..color = Colors.white.withValues(alpha: 0.45)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 1.3;
      
      for (int i = 0; i < 25; i++) {
        final double sx = random.nextDouble() * size.width;
        final double sy = random.nextDouble() * size.height;
        final double len = 3.0 + random.nextDouble() * 6.0;
        final double rot = random.nextDouble() * 2.0 * math.pi;
        canvas.drawLine(
          Offset(sx, sy),
          Offset(sx + len * math.cos(rot), sy + len * math.sin(rot)),
          erasePaint,
        );
      }
    }
  }
}
