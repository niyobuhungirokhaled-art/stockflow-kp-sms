import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'services/background_service.dart';
import 'screen/register_page.dart';
import 'screen/dashboard_page.dart';
import 'superadmin/home.dart';
import 'screen/ecommerce_chats_page.dart';

import 'screen/login_page.dart';
import 'services/database_helper.dart';
import 'services/apiservice.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:youtube_player_flutter/youtube_player_flutter.dart';

final ValueNotifier<ThemeMode> themeNotifier = ValueNotifier(ThemeMode.light);
final ValueNotifier<Locale> localeNotifier = ValueNotifier(
  const Locale('en', ''),
);

class NavigationService {
  static GlobalKey<NavigatorState> navigatorKey = GlobalKey<NavigatorState>();
}

String? pendingNotificationPayload;

void main() async {
  WidgetsFlutterBinding.ensureInitialized();

  if (!kIsWeb && (Platform.isLinux || Platform.isWindows || Platform.isMacOS)) {
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
  }

  await initializeBackgroundService();

  SystemChrome.setEnabledSystemUIMode(SystemUiMode.edgeToEdge);

  SystemChrome.setSystemUIOverlayStyle(
    const SystemUiOverlayStyle(
      statusBarColor: Colors.transparent,
      statusBarIconBrightness: Brightness.dark,
      statusBarBrightness: Brightness.light,
      systemNavigationBarColor: Colors.transparent,
      systemNavigationBarIconBrightness: Brightness.dark,
      systemNavigationBarDividerColor: Colors.transparent,
    ),
  );

  // Load language and theme preference
  try {
    final prefs = await SharedPreferences.getInstance();
    final savedLanguage = prefs.getString('app_language_code');
    final String langCode = savedLanguage == 'sw' ? 'sw' : 'en';
    localeNotifier.value = Locale(langCode, '');

    final String themeStr = prefs.getString('app_theme_mode') ?? 'light';
    if (themeStr == 'dark') {
      themeNotifier.value = ThemeMode.dark;
    } else {
      themeNotifier.value = ThemeMode.light;
    }
  } catch (_) {}

  runApp(const StockFlowApp());
}

class AppColors {
  static const primaryBlue = Color(0xFF2448E8);
  static const darkBlue = Color(0xFF101F66);
  static const orange = Color(0xFFFF6B22);
  static const textGrey = Color(0xFF4B5575);
  static const lightGrey = Color(0xFFE5E8F1);
}

class StockFlowApp extends StatelessWidget {
  const StockFlowApp({super.key});

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<ThemeMode>(
      valueListenable: themeNotifier,
      builder: (_, ThemeMode currentMode, __) {
        return ValueListenableBuilder<Locale>(
          valueListenable: localeNotifier,
          builder: (_, Locale currentLocale, __) {
            return MaterialApp(
              navigatorKey: NavigationService.navigatorKey,
              debugShowCheckedModeBanner: false,
              title: 'StockFlow KP',
              theme: ThemeData(
                useMaterial3: true,
                scaffoldBackgroundColor: Colors.white,
                colorScheme: ColorScheme.fromSeed(
                  seedColor: AppColors.primaryBlue,
                ),
                appBarTheme: const AppBarTheme(
                  backgroundColor: Colors.white,
                  foregroundColor: AppColors.darkBlue,
                ),
              ),
              darkTheme: ThemeData.dark(useMaterial3: true).copyWith(
                scaffoldBackgroundColor: const Color(0xFF090D1A),
                colorScheme: ColorScheme.fromSeed(
                  seedColor: AppColors.primaryBlue,
                  brightness: Brightness.dark,
                ),
                appBarTheme: const AppBarTheme(
                  backgroundColor: Color(0xFF090D1A),
                  foregroundColor: Colors.white,
                ),
                cardColor: const Color(0xFF10172D),
              ),
              themeMode: currentMode,
              localizationsDelegates: const [
                AppLocalizations.delegate,
                GlobalMaterialLocalizations.delegate,
                GlobalWidgetsLocalizations.delegate,
                GlobalCupertinoLocalizations.delegate,
              ],
              supportedLocales: const [Locale('en', ''), Locale('sw', '')],
              locale: currentLocale,
              home: const AuthCheck(),
            );
          },
        );
      },
    );
  }
}

class AuthCheck extends StatefulWidget {
  const AuthCheck({super.key});

  @override
  State<AuthCheck> createState() => _AuthCheckState();
}

class _AuthCheckState extends State<AuthCheck> {
  @override
  void initState() {
    super.initState();
    _checkAuthStatus();
  }

  Future<void> _checkAuthStatus() async {
    final owner = await DatabaseHelper().getOwner();

    if (!mounted) return;

    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (owner != null && owner.token.isNotEmpty) {
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(
            builder:
                (context) =>
                    owner.role == 'super_admin'
                        ? const SuperAdminHome()
                        : const DashboardPage(),
          ),
          (route) => false,
        );
        if (owner.role == 'super_admin') {
          pendingNotificationPayload = null;
        } else if (pendingNotificationPayload != null) {
          Future.delayed(const Duration(milliseconds: 500), () {
            NavigationService.navigatorKey.currentState?.push(
              MaterialPageRoute(
                builder: (context) => const EcommerceChatsPage(),
              ),
            );
            pendingNotificationPayload = null;
          });
        }
      } else {
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (context) => const WelcomePage()),
          (route) => false,
        );
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      backgroundColor: Colors.white,
      body: Center(child: CircularProgressIndicator()),
    );
  }
}

class WelcomePage extends StatelessWidget {
  const WelcomePage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SizedBox.expand(
        child: Stack(
          children: [
            const Positioned.fill(child: WelcomeBackground()),

            SafeArea(
              bottom: true,
              child: LayoutBuilder(
                builder: (context, constraints) {
                  final bool isSmallHeight = constraints.maxHeight < 720;
                  final bool isLandscape = constraints.maxHeight < 500;
                  final bool isTablet = constraints.maxWidth > 600;

                  final double horizontalPadding =
                      isTablet ? constraints.maxWidth * 0.20 : 22;

                  final childContent = Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (isLandscape)
                        SizedBox(height: 120, child: _TopContent(compact: true))
                      else
                        Flexible(
                          flex: isSmallHeight ? 14 : 16,
                          child: _TopContent(compact: isSmallHeight),
                        ),

                      SizedBox(height: isSmallHeight ? 6 : 12),

                      if (isLandscape)
                        const SizedBox(height: 160, child: DashboardPreview())
                      else
                        Expanded(
                          flex: isSmallHeight ? 13 : 15,
                          child: const DashboardPreview(),
                        ),

                      SizedBox(height: isSmallHeight ? 10 : 20),

                      GetStartedButton(compact: isSmallHeight || isLandscape),

                      SizedBox(height: isSmallHeight ? 8 : 12),

                      WatchDemoButton(compact: isSmallHeight || isLandscape),

                      SizedBox(height: isSmallHeight ? 10 : 18),

                      Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          const Text(
                            'Already have an account? ',
                            style: TextStyle(
                              color: AppColors.textGrey,
                              fontSize: 14,
                            ),
                          ),
                          GestureDetector(
                            onTap: () {
                              Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder: (context) => const LoginPage(),
                                ),
                              );
                            },
                            child: const Text(
                              'Login',
                              style: TextStyle(
                                color: AppColors.primaryBlue,
                                fontSize: 14,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ),
                        ],
                      ),

                      SizedBox(height: isSmallHeight ? 10 : 18),

                      const PageIndicator(),

                      SizedBox(height: isSmallHeight ? 4 : 8),
                    ],
                  );

                  return Padding(
                    padding: EdgeInsets.fromLTRB(
                      horizontalPadding,
                      isSmallHeight ? 8 : 16,
                      horizontalPadding,
                      12,
                    ),
                    child:
                        isLandscape
                            ? SingleChildScrollView(child: childContent)
                            : childContent,
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _TopContent extends StatelessWidget {
  final bool compact;

  const _TopContent({required this.compact});

  @override
  Widget build(BuildContext context) {
    return FittedBox(
      fit: BoxFit.scaleDown,
      alignment: Alignment.topCenter,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          StockFlowLogo(size: compact ? 72 : 88),

          SizedBox(height: compact ? 4 : 8),

          const BrandName(),

          SizedBox(height: compact ? 14 : 22),

          const WelcomeHeading(),

          SizedBox(height: compact ? 8 : 13),

          const WelcomeDescription(),
        ],
      ),
    );
  }
}

class BrandName extends StatelessWidget {
  const BrandName({super.key});

  @override
  Widget build(BuildContext context) {
    return RichText(
      textAlign: TextAlign.center,
      text: const TextSpan(
        children: [
          TextSpan(
            text: 'STOCKFLOW ',
            style: TextStyle(
              color: AppColors.darkBlue,
              fontSize: 25,
              fontWeight: FontWeight.w900,
              letterSpacing: -0.7,
            ),
          ),
          TextSpan(
            text: 'KP',
            style: TextStyle(
              color: AppColors.orange,
              fontSize: 25,
              fontWeight: FontWeight.w900,
              letterSpacing: -0.5,
            ),
          ),
        ],
      ),
    );
  }
}

class WelcomeHeading extends StatelessWidget {
  const WelcomeHeading({super.key});

  @override
  Widget build(BuildContext context) {
    return RichText(
      textAlign: TextAlign.center,
      text: const TextSpan(
        style: TextStyle(
          color: AppColors.darkBlue,
          fontSize: 29,
          height: 1.22,
          fontWeight: FontWeight.w800,
          letterSpacing: -0.8,
        ),
        children: [
          TextSpan(text: 'Manage Your Business\n'),
          TextSpan(text: 'Smarter, Faster, '),
          TextSpan(text: 'Better.', style: TextStyle(color: AppColors.orange)),
        ],
      ),
    );
  }
}

class WelcomeDescription extends StatelessWidget {
  const WelcomeDescription({super.key});

  @override
  Widget build(BuildContext context) {
    return const Text(
      'All-in-one platform for inventory, POS, sales,\n'
      'purchases, reports and multi-branch\n'
      'management.',
      textAlign: TextAlign.center,
      style: TextStyle(
        color: AppColors.textGrey,
        fontSize: 14.5,
        height: 1.45,
        fontWeight: FontWeight.w400,
      ),
    );
  }
}

class StockFlowLogo extends StatelessWidget {
  final double size;

  const StockFlowLogo({super.key, this.size = 88});

  @override
  Widget build(BuildContext context) {
    return Image.asset('assets/favicon.png', width: size, height: size);
  }
}

class DashboardPreview extends StatelessWidget {
  const DashboardPreview({super.key});

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        return Stack(
          clipBehavior: Clip.none,
          alignment: Alignment.center,
          children: [
            Positioned.fill(
              left: -35,
              right: -35,
              top: -18,
              bottom: -20,
              child: Container(
                decoration: BoxDecoration(
                  gradient: RadialGradient(
                    radius: 0.85,
                    colors: [
                      const Color(0xFFFFECD5).withValues(alpha: 0.75),
                      const Color(0xFFE8ECFF).withValues(alpha: 0.50),
                      Colors.transparent,
                    ],
                  ),
                ),
              ),
            ),

            Center(
              child: AspectRatio(
                aspectRatio: 1.32,
                child: Transform.rotate(
                  angle: 0.02,
                  child: Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.97),
                      borderRadius: BorderRadius.circular(22),
                      border: Border.all(color: const Color(0xFFE9EDFA)),
                      boxShadow: [
                        BoxShadow(
                          color: const Color(
                            0xFF18275C,
                          ).withValues(alpha: 0.15),
                          blurRadius: 30,
                          offset: const Offset(0, 16),
                        ),
                      ],
                    ),
                    child: const Row(
                      children: [
                        DashboardSideBar(),

                        SizedBox(width: 10),

                        Expanded(child: DashboardBody()),
                      ],
                    ),
                  ),
                ),
              ),
            ),

            Positioned(
              left: -7,
              bottom: 3,
              child: FloatingDashboardCard(
                size: 58,
                icon: Icons.shopping_bag_outlined,
                iconColor: Color(0xFF11B85B),
                iconSize: 31,
              ),
            ),

            Positioned(
              right: -9,
              bottom: 12,
              child: FloatingDashboardCard(
                size: 72,
                icon: Icons.bar_chart_rounded,
                iconColor: Color(0xFF5365F5),
                iconSize: 42,
              ),
            ),
          ],
        );
      },
    );
  }
}

class DashboardBody extends StatelessWidget {
  const DashboardBody({super.key});

  @override
  Widget build(BuildContext context) {
    return const Column(
      children: [
        DashboardTopBar(),

        SizedBox(height: 10),

        DashboardStatistics(),

        SizedBox(height: 10),

        Expanded(child: SalesChartCard()),
      ],
    );
  }
}

class DashboardSideBar extends StatelessWidget {
  const DashboardSideBar({super.key});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 51,
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          colors: [Color(0xFF315AF2), Color(0xFF1232B9)],
        ),
        borderRadius: BorderRadius.circular(17),
      ),
      child: const Column(
        children: [
          SizedBox(height: 13),

          SmallStockLogo(),

          SizedBox(height: 13),

          Expanded(
            child: FittedBox(
              fit: BoxFit.scaleDown,
              child: Column(
                mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                children: [
                  SidebarIcon(icon: Icons.grid_view_rounded, selected: true),
                  SizedBox(height: 6),
                  SidebarIcon(icon: Icons.inventory_2_outlined),
                  SizedBox(height: 6),
                  SidebarIcon(icon: Icons.shopping_cart_outlined),
                  SizedBox(height: 6),
                  SidebarIcon(icon: Icons.show_chart_rounded),
                  SizedBox(height: 6),
                  SidebarIcon(icon: Icons.person_outline_rounded),
                ],
              ),
            ),
          ),

          SizedBox(height: 8),
        ],
      ),
    );
  }
}

class SmallStockLogo extends StatelessWidget {
  const SmallStockLogo({super.key});

  @override
  Widget build(BuildContext context) {
    return Image.asset('assets/favicon.png', width: 29, height: 26);
  }
}

class SidebarIcon extends StatelessWidget {
  final IconData icon;
  final bool selected;

  const SidebarIcon({super.key, required this.icon, this.selected = false});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 38,
      height: 38,
      decoration: BoxDecoration(
        color:
            selected
                ? Colors.white.withValues(alpha: 0.18)
                : Colors.transparent,
        borderRadius: BorderRadius.circular(11),
      ),
      child: Icon(icon, color: Colors.white, size: 20),
    );
  }
}

class DashboardTopBar extends StatelessWidget {
  const DashboardTopBar({super.key});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Container(
          height: 7,
          width: 30,
          decoration: BoxDecoration(
            color: const Color(0xFFE5EAF9),
            borderRadius: BorderRadius.circular(20),
          ),
        ),

        const SizedBox(width: 7),

        Container(
          height: 7,
          width: 58,
          decoration: BoxDecoration(
            color: const Color(0xFFD3DCF7),
            borderRadius: BorderRadius.circular(20),
          ),
        ),
      ],
    );
  }
}

class DashboardStatistics extends StatelessWidget {
  const DashboardStatistics({super.key});

  @override
  Widget build(BuildContext context) {
    return const Row(
      children: [
        Expanded(
          child: StatisticCard(
            title: 'Total Revenue',
            value: 'TZS 18.5M',
            percentage: '12.4%',
            positive: true,
          ),
        ),

        SizedBox(width: 6),

        Expanded(
          child: StatisticCard(
            title: 'Total Sales',
            value: '2,450',
            percentage: '8.6%',
            positive: true,
          ),
        ),

        SizedBox(width: 6),

        Expanded(
          child: StatisticCard(
            title: 'Low Stock',
            value: '12',
            percentage: '3.2%',
            positive: false,
          ),
        ),
      ],
    );
  }
}

class StatisticCard extends StatelessWidget {
  final String title;
  final String value;
  final String percentage;
  final bool positive;

  const StatisticCard({
    super.key,
    required this.title,
    required this.value,
    required this.percentage,
    required this.positive,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 72,
      padding: const EdgeInsets.all(7),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(11),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF1A2D63).withValues(alpha: 0.07),
            blurRadius: 10,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      child: FittedBox(
        fit: BoxFit.scaleDown,
        alignment: Alignment.topLeft,
        child: SizedBox(
          width: 90,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                maxLines: 1,
                style: const TextStyle(
                  color: Color(0xFF526080),
                  fontSize: 8.5,
                  fontWeight: FontWeight.w500,
                ),
              ),

              const SizedBox(height: 5),

              Text(
                value,
                maxLines: 1,
                style: const TextStyle(
                  color: Color(0xFF111827),
                  fontSize: 13,
                  fontWeight: FontWeight.w800,
                ),
              ),

              const SizedBox(height: 5),

              Container(
                padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
                decoration: BoxDecoration(
                  color:
                      positive
                          ? const Color(0xFFE8FAEF)
                          : const Color(0xFFFFEEEE),
                  borderRadius: BorderRadius.circular(5),
                ),
                child: Text(
                  '${positive ? '↑' : '↓'} $percentage',
                  style: TextStyle(
                    color:
                        positive
                            ? const Color(0xFF16A85A)
                            : const Color(0xFFF04444),
                    fontSize: 7,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class SalesChartCard extends StatelessWidget {
  const SalesChartCard({super.key});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(12, 12, 12, 9),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF1A2D63).withValues(alpha: 0.08),
            blurRadius: 14,
            offset: const Offset(0, 7),
          ),
        ],
      ),
      child: Column(
        children: [
          Align(
            alignment: Alignment.centerLeft,
            child: Container(
              height: 6,
              width: 35,
              decoration: BoxDecoration(
                color: const Color(0xFFE9EDF8),
                borderRadius: BorderRadius.circular(20),
              ),
            ),
          ),

          const SizedBox(height: 8),

          const Expanded(
            child: CustomPaint(
              size: Size.infinite,
              painter: SalesChartPainter(),
            ),
          ),

          const SizedBox(height: 7),

          Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: List.generate(4, (index) {
              return Container(
                width: 26,
                height: 5,
                decoration: BoxDecoration(
                  color: const Color(0xFFE9EDF8),
                  borderRadius: BorderRadius.circular(10),
                ),
              );
            }),
          ),
        ],
      ),
    );
  }
}

class SalesChartPainter extends CustomPainter {
  const SalesChartPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final Paint gridPaint =
        Paint()
          ..color = const Color(0xFFF0F3FA)
          ..strokeWidth = 1;

    for (int i = 1; i <= 4; i++) {
      final double y = size.height * i / 5;

      canvas.drawLine(Offset(0, y), Offset(size.width, y), gridPaint);
    }

    final List<Offset> points = [
      Offset(0, size.height * 0.79),
      Offset(size.width * 0.10, size.height * 0.65),
      Offset(size.width * 0.19, size.height * 0.82),
      Offset(size.width * 0.29, size.height * 0.55),
      Offset(size.width * 0.39, size.height * 0.57),
      Offset(size.width * 0.48, size.height * 0.50),
      Offset(size.width * 0.57, size.height * 0.32),
      Offset(size.width * 0.67, size.height * 0.37),
      Offset(size.width * 0.78, size.height * 0.24),
      Offset(size.width * 0.88, size.height * 0.26),
      Offset(size.width, size.height * 0.10),
    ];

    final Path linePath = Path()..moveTo(points.first.dx, points.first.dy);

    for (int i = 1; i < points.length; i++) {
      final Offset previous = points[i - 1];
      final Offset current = points[i];

      final double controlX = (previous.dx + current.dx) / 2;

      linePath.cubicTo(
        controlX,
        previous.dy,
        controlX,
        current.dy,
        current.dx,
        current.dy,
      );
    }

    final Path fillPath =
        Path.from(linePath)
          ..lineTo(size.width, size.height)
          ..lineTo(0, size.height)
          ..close();

    final Paint fillPaint =
        Paint()
          ..shader = const LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [Color(0x553B63F3), Color(0x003B63F3)],
          ).createShader(Rect.fromLTWH(0, 0, size.width, size.height));

    canvas.drawPath(fillPath, fillPaint);

    final Paint linePaint =
        Paint()
          ..color = const Color(0xFF3158F5)
          ..strokeWidth = 2.5
          ..style = PaintingStyle.stroke
          ..strokeCap = StrokeCap.round;

    canvas.drawPath(linePath, linePaint);

    final Offset lastPoint = points.last;

    canvas.drawCircle(lastPoint, 7, Paint()..color = const Color(0x553158F5));

    canvas.drawCircle(lastPoint, 3.8, Paint()..color = const Color(0xFF3158F5));

    canvas.drawCircle(lastPoint, 1.6, Paint()..color = Colors.white);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) {
    return false;
  }
}

class FloatingDashboardCard extends StatelessWidget {
  final double size;
  final IconData icon;
  final Color iconColor;
  final double iconSize;

  const FloatingDashboardCard({
    super.key,
    required this.size,
    required this.icon,
    required this.iconColor,
    required this.iconSize,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(size * 0.28),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF17275D).withValues(alpha: 0.15),
            blurRadius: 22,
            offset: const Offset(0, 10),
          ),
        ],
      ),
      child: Center(child: Icon(icon, color: iconColor, size: iconSize)),
    );
  }
}

class GetStartedButton extends StatelessWidget {
  final bool compact;

  const GetStartedButton({super.key, required this.compact});

  @override
  Widget build(BuildContext context) {
    return Container(
      height: compact ? 53 : 59,
      width: double.infinity,
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.centerLeft,
          end: Alignment.centerRight,
          colors: [Color(0xFF315AF5), Color(0xFF1038C8)],
        ),
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: AppColors.primaryBlue.withValues(alpha: 0.24),
            blurRadius: 20,
            offset: const Offset(0, 9),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(12),
          onTap: () {
            Navigator.of(
              context,
            ).push(MaterialPageRoute(builder: (_) => const RegisterPage()));
          },
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 22),
            child: Row(
              children: [
                const Spacer(),

                Text(
                  'Get Started',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: compact ? 17 : 19,
                    fontWeight: FontWeight.w700,
                  ),
                ),

                const Spacer(),

                Icon(
                  Icons.arrow_forward_rounded,
                  color: Colors.white,
                  size: compact ? 25 : 29,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class WatchDemoButton extends StatelessWidget {
  final bool compact;

  const WatchDemoButton({super.key, required this.compact});

  Future<void> _handleWatchDemo(BuildContext context) async {
    final messenger = ScaffoldMessenger.of(context);
    try {
      final info = await ApiService.fetchSystemInfo();
      final demoLink = info?['demo_link']?.toString().trim();

      if (demoLink != null && demoLink.isNotEmpty) {
        String? videoId = YoutubePlayer.convertUrlToId(demoLink);
        if ((videoId == null || videoId.isEmpty) &&
            demoLink.contains('/shorts/')) {
          final parts = demoLink.split('/shorts/');
          if (parts.length > 1) {
            videoId = parts[1].split('?')[0].split('&')[0].trim();
          }
        }

        if (videoId != null && videoId.isNotEmpty) {
          if (!context.mounted) return;
          showDialog(
            context: context,
            builder: (context) => DemoVideoDialog(videoUrl: demoLink),
          );
          return;
        }

        // Fallback for non-YouTube links
        Uri url = Uri.parse(demoLink);
        if (!url.hasScheme) {
          url = Uri.parse('https://$demoLink');
        }
        if (await canLaunchUrl(url)) {
          await launchUrl(url, mode: LaunchMode.externalApplication);
          return;
        }
      }

      messenger.showSnackBar(
        const SnackBar(
          content: Text('Demo video will be available soon.'),
          behavior: SnackBarBehavior.floating,
        ),
      );
    } catch (e) {
      messenger.showSnackBar(
        const SnackBar(
          content: Text(
            'Unable to open demo video. Please check your connection.',
          ),
          behavior: SnackBarBehavior.floating,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: compact ? 53 : 59,
      width: double.infinity,
      child: OutlinedButton(
        onPressed: () => _handleWatchDemo(context),
        style: OutlinedButton.styleFrom(
          foregroundColor: AppColors.primaryBlue,
          backgroundColor: Colors.white.withValues(alpha: 0.75),
          side: const BorderSide(color: AppColors.primaryBlue, width: 1.3),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: compact ? 28 : 31,
              height: compact ? 28 : 31,
              decoration: BoxDecoration(
                color: const Color(0xFFF1F5FF),
                shape: BoxShape.circle,
                border: Border.all(color: AppColors.primaryBlue, width: 1.2),
              ),
              child: Icon(
                Icons.play_arrow_rounded,
                color: AppColors.primaryBlue,
                size: compact ? 18 : 20,
              ),
            ),

            const SizedBox(width: 12),

            Text(
              'Watch Demo',
              style: TextStyle(
                fontSize: compact ? 16 : 18,
                fontWeight: FontWeight.w700,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class PageIndicator extends StatelessWidget {
  const PageIndicator({super.key});

  Widget _buildDot({required bool active}) {
    return AnimatedContainer(
      duration: const Duration(milliseconds: 250),
      margin: const EdgeInsets.symmetric(horizontal: 4),
      width: active ? 13 : 12,
      height: active ? 13 : 12,
      decoration: BoxDecoration(
        color: active ? AppColors.primaryBlue : AppColors.lightGrey,
        shape: BoxShape.circle,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        _buildDot(active: true),
        const SizedBox(width: 15),
        _buildDot(active: false),
        const SizedBox(width: 15),
        _buildDot(active: false),
      ],
    );
  }
}

class WelcomeBackground extends StatelessWidget {
  const WelcomeBackground({super.key});

  @override
  Widget build(BuildContext context) {
    return Container(
      color: Colors.white,
      child: Stack(
        children: [
          Positioned(
            top: -150,
            left: -120,
            child: Container(
              width: 390,
              height: 390,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                gradient: RadialGradient(
                  colors: [
                    const Color(0xFFFFE5CC).withValues(alpha: 0.85),
                    const Color(0xFFE6EBFF).withValues(alpha: 0.65),
                    Colors.transparent,
                  ],
                ),
              ),
            ),
          ),

          Positioned(
            top: -140,
            right: -170,
            child: Container(
              width: 430,
              height: 430,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                gradient: RadialGradient(
                  colors: [
                    const Color(0xFFFFEEE0).withValues(alpha: 0.55),
                    Colors.transparent,
                  ],
                ),
              ),
            ),
          ),

          Positioned(
            left: -180,
            right: -180,
            top: 360,
            child: Container(
              height: 450,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                gradient: RadialGradient(
                  colors: [
                    const Color(0xFFEAEFFF).withValues(alpha: 0.60),
                    const Color(0xFFFFF0DE).withValues(alpha: 0.40),
                    Colors.transparent,
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class DemoVideoDialog extends StatefulWidget {
  final String videoUrl;

  const DemoVideoDialog({super.key, required this.videoUrl});

  @override
  State<DemoVideoDialog> createState() => _DemoVideoDialogState();
}

class _DemoVideoDialogState extends State<DemoVideoDialog> {
  YoutubePlayerController? _controller;
  bool _hasError = false;

  @override
  void initState() {
    super.initState();
    String? videoId = YoutubePlayer.convertUrlToId(widget.videoUrl);
    if ((videoId == null || videoId.isEmpty) &&
        widget.videoUrl.contains('/shorts/')) {
      final parts = widget.videoUrl.split('/shorts/');
      if (parts.length > 1) {
        videoId = parts[1].split('?')[0].split('&')[0].trim();
      }
    }

    if (videoId != null && videoId.isNotEmpty) {
      _controller = YoutubePlayerController(
        initialVideoId: videoId,
        flags: const YoutubePlayerFlags(
          autoPlay: true,
          mute: false,
          enableCaption: true,
        ),
      );
    } else {
      _hasError = true;
    }
  }

  @override
  void dispose() {
    _controller?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Dialog(
      backgroundColor: Colors.black,
      insetPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(16),
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                color: Colors.grey.shade900,
                padding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 8,
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Row(
                      children: [
                        Icon(
                          Icons.play_circle_fill,
                          color: Color(0xFF2563EB),
                          size: 20,
                        ),
                        SizedBox(width: 8),
                        Text(
                          'StockFlow Demo Video',
                          style: TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                            fontSize: 15,
                          ),
                        ),
                      ],
                    ),
                    IconButton(
                      icon: const Icon(
                        Icons.close,
                        color: Colors.white,
                        size: 20,
                      ),
                      onPressed: () => Navigator.of(context).pop(),
                    ),
                  ],
                ),
              ),
              if (_controller != null && !_hasError)
                YoutubePlayer(
                  controller: _controller!,
                  showVideoProgressIndicator: true,
                  progressIndicatorColor: const Color(0xFF2563EB),
                  progressColors: const ProgressBarColors(
                    playedColor: Color(0xFF2563EB),
                    handleColor: Color(0xFF2563EB),
                  ),
                )
              else
                Padding(
                  padding: const EdgeInsets.all(24.0),
                  child: Column(
                    children: [
                      const Icon(
                        Icons.error_outline,
                        color: Colors.red,
                        size: 48,
                      ),
                      const SizedBox(height: 12),
                      const Text(
                        'Could not play video inside app',
                        style: TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      const SizedBox(height: 12),
                      ElevatedButton(
                        onPressed: () {
                          Navigator.pop(context);
                          launchUrl(
                            Uri.parse(widget.videoUrl),
                            mode: LaunchMode.externalApplication,
                          );
                        },
                        child: const Text('Open in Browser'),
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}
