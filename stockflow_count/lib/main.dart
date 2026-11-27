import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'services/api_service.dart';
import 'screens/dashboard_page.dart';

void main() {
  runApp(const ProviderScope(child: MyApp()));
}

const _purple = Color(0xFF4923D7);
const _ink = Color(0xFF10134D);

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) => MaterialApp(
    debugShowCheckedModeBanner: false,
    title: 'StockFlow Count',
    theme: ThemeData(
      useMaterial3: true,
      colorScheme: ColorScheme.fromSeed(seedColor: _purple),
      scaffoldBackgroundColor: const Color(0xFFF5F6FB),
      appBarTheme: const AppBarTheme(
        backgroundColor: Color(0xFF3E279C),
        foregroundColor: Colors.white,
        elevation: 0,
        centerTitle: false,
        titleTextStyle: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
        systemOverlayStyle: SystemUiOverlayStyle.light,
      ),
      cardTheme: CardThemeData(
        color: Colors.white,
        surfaceTintColor: Colors.transparent,
        elevation: 2,
        shadowColor: const Color(0x18343B69),
        margin: const EdgeInsets.symmetric(vertical: 5),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(13),
          side: const BorderSide(color: Color(0xFFE6E9F3)),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: _purple,
          foregroundColor: Colors.white,
          minimumSize: const Size(0, 48),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          textStyle: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
        ),
      ),
      tabBarTheme: const TabBarThemeData(
        labelColor: _purple,
        unselectedLabelColor: Color(0xFF25304B),
        indicatorColor: _purple,
        indicatorSize: TabBarIndicatorSize.tab,
        dividerColor: Color(0xFFE6E9F3),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: const Color(0xFFF5F6FB),
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 16,
          vertical: 15,
        ),
        prefixIconColor: const Color(0xFF535C75),
        hintStyle: const TextStyle(color: Color(0xFF404B66), fontSize: 14),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(11),
          borderSide: const BorderSide(color: Color(0xFFD0D5E3)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(11),
          borderSide: const BorderSide(color: Color(0xFFD0D5E3)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(11),
          borderSide: const BorderSide(color: _purple, width: 1.5),
        ),
      ),
    ),
    home: const AuthGate(),
  );
}

class AuthGate extends StatefulWidget {
  const AuthGate({super.key});
  @override
  State<AuthGate> createState() => _AuthGateState();
}

class _AuthGateState extends State<AuthGate> {
  final _api = ApiService();
  CountUser? _user;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _restore();
  }

  Future<void> _restore() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final user = await _api.restoreSession();
      if (mounted) setState(() => _user = user);
    } catch (error) {
      if (mounted) setState(() => _error = '$error');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }
    if (_error != null) {
      return Scaffold(
        body: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(_error!),
                const SizedBox(height: 16),
                FilledButton(
                  onPressed: _restore,
                  child: const Text('Jaribu tena'),
                ),
              ],
            ),
          ),
        ),
      );
    }
    if (_user != null) {
      return DashboardPage(
        user: _user!,
        api: _api,
        onLogout: () => setState(() => _user = null),
      );
    }
    return LoginPage(
      api: _api,
      onLogin: (user) => setState(() => _user = user),
    );
  }
}

class LoginPage extends StatefulWidget {
  const LoginPage({super.key, required this.api, required this.onLogin});
  final ApiService api;
  final ValueChanged<CountUser> onLogin;

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final _formKey = GlobalKey<FormState>();
  bool _hidePassword = true;

  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _busy = false;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _login() async {
    if (_busy || !_formKey.currentState!.validate()) return;
    FocusScope.of(context).unfocus();
    setState(() => _busy = true);
    try {
      final user = await widget.api.login(_email.text, _password.text);
      if (mounted) widget.onLogin(user);
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text('$error')));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => AnnotatedRegion<SystemUiOverlayStyle>(
    value: SystemUiOverlayStyle.light.copyWith(
      statusBarColor: Colors.transparent,
      systemNavigationBarColor: const Color(0xFF603DF0),
    ),
    child: Scaffold(
      body: Stack(
        children: [
          const Positioned.fill(
            child: CustomPaint(painter: _BackgroundPainter()),
          ),
          SafeArea(
            child: LayoutBuilder(
              builder:
                  (context, constraints) => SingleChildScrollView(
                    padding: const EdgeInsets.symmetric(horizontal: 20),
                    child: ConstrainedBox(
                      constraints: BoxConstraints(
                        minHeight: constraints.maxHeight,
                      ),
                      child: Center(
                        child: ConstrainedBox(
                          constraints: const BoxConstraints(maxWidth: 400),
                          child: Padding(
                            padding: const EdgeInsets.only(top: 56, bottom: 72),
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Container(
                                  width: 78,
                                  height: 78,
                                  decoration: BoxDecoration(
                                    gradient: const LinearGradient(
                                      begin: Alignment.topLeft,
                                      end: Alignment.bottomRight,
                                      colors: [
                                        Color(0xFF5130E8),
                                        Color(0xFF3415B5),
                                      ],
                                    ),
                                    borderRadius: BorderRadius.circular(22),
                                  ),
                                  child: const Padding(
                                    padding: EdgeInsets.all(14),
                                    child: CustomPaint(
                                      painter: _BarcodePainter(),
                                    ),
                                  ),
                                ),
                                const SizedBox(height: 14),
                                const Text(
                                  'StockFlow Count',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(
                                    fontSize: 29,
                                    fontWeight: FontWeight.w800,
                                    color: _ink,
                                    letterSpacing: -1.1,
                                  ),
                                ),
                                const SizedBox(height: 2),
                                const Text(
                                  'Smart Inventory Counting',
                                  style: TextStyle(
                                    fontSize: 16,
                                    color: Color(0xFF364362),
                                  ),
                                ),
                                const SizedBox(height: 38),
                                _buildForm(),
                                const SizedBox(height: 29),
                                const Row(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    Icon(
                                      Icons.signal_cellular_alt_rounded,
                                      color: Color(0xFF6039EF),
                                      size: 25,
                                    ),
                                    SizedBox(width: 6),
                                    Text(
                                      'Powered by ',
                                      style: TextStyle(
                                        fontSize: 13,
                                        color: Color(0xFF45516D),
                                      ),
                                    ),
                                    Text(
                                      'StockFlowKP',
                                      style: TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w700,
                                        color: _ink,
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
            ),
          ),
        ],
      ),
    ),
  );

  Widget _buildForm() => Container(
    padding: const EdgeInsets.all(16),
    decoration: BoxDecoration(
      color: Colors.white.withValues(alpha: 0.88),
      borderRadius: BorderRadius.circular(17),
      border: Border.all(color: const Color(0xFFE0E4F4)),
      boxShadow: const [
        BoxShadow(
          color: Color(0x0C31366B),
          blurRadius: 12,
          offset: Offset(0, 3),
        ),
      ],
    ),
    child: Form(
      key: _formKey,
      child: AutofillGroup(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Sign in',
              style: TextStyle(
                fontSize: 22,
                fontWeight: FontWeight.w700,
                color: Color(0xFF10121C),
              ),
            ),
            const SizedBox(height: 17),
            TextFormField(
              controller: _email,
              keyboardType: TextInputType.emailAddress,
              decoration: const InputDecoration(
                hintText: 'Email',
                prefixIcon: Icon(Icons.person_outline_rounded),
              ),
              autofillHints: const [AutofillHints.email],
              textInputAction: TextInputAction.next,
              autocorrect: false,
              validator:
                  (value) =>
                      value == null || value.trim().isEmpty
                          ? 'Enter your email'
                          : null,
            ),
            const SizedBox(height: 15),
            TextFormField(
              controller: _password,
              obscureText: _hidePassword,
              enableSuggestions: false,
              autocorrect: false,
              autofillHints: const [AutofillHints.password],
              textInputAction: TextInputAction.done,
              onFieldSubmitted: (_) => _login(),
              validator:
                  (value) =>
                      value == null || value.isEmpty
                          ? 'Enter your password'
                          : null,
              decoration: InputDecoration(
                hintText: 'Password',
                prefixIcon: const Icon(Icons.lock_outline_rounded),
                suffixIcon: IconButton(
                  tooltip: _hidePassword ? 'Show password' : 'Hide password',
                  onPressed:
                      () => setState(() => _hidePassword = !_hidePassword),
                  icon: Icon(
                    _hidePassword
                        ? Icons.visibility_outlined
                        : Icons.visibility_off_outlined,
                    size: 21,
                  ),
                ),
              ),
            ),
            const SizedBox(height: 26),
            FilledButton(
              onPressed: _busy ? null : _login,
              style: FilledButton.styleFrom(
                backgroundColor: _purple,
                foregroundColor: Colors.white,
                minimumSize: const Size.fromHeight(48),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child:
                  _busy
                      ? const SizedBox(
                        width: 22,
                        height: 22,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                      : const Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(Icons.arrow_forward_rounded, size: 23),
                          SizedBox(width: 9),
                          Text(
                            'Login',
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ],
                      ),
            ),
            const SizedBox(height: 14),
          ],
        ),
      ),
    ),
  );
}

class _BackgroundPainter extends CustomPainter {
  const _BackgroundPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final rect = Offset.zero & size;
    canvas.drawRect(
      rect,
      Paint()
        ..shader = const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [Color(0xFFF9FAFF), Color(0xFFE9EDF9)],
        ).createShader(rect),
    );
    final topAccent =
        Path()
          ..lineTo(size.width, 0)
          ..lineTo(size.width, size.height * .065)
          ..cubicTo(
            size.width * .66,
            size.height * .05,
            size.width * .1,
            size.height * .13,
            0,
            size.height * .255,
          )
          ..close();
    canvas.drawPath(topAccent, Paint()..color = const Color(0xFFBDB5FF));
    final top =
        Path()
          ..lineTo(size.width, 0)
          ..lineTo(size.width, size.height * .06)
          ..cubicTo(
            size.width * .64,
            size.height * .045,
            size.width * .13,
            size.height * .09,
            0,
            size.height * .23,
          )
          ..close();
    canvas.drawPath(
      top,
      Paint()
        ..shader = const LinearGradient(
          colors: [Color(0xFF4D2BD3), Color(0xFF35219D)],
        ).createShader(rect),
    );
    final bottomAccent =
        Path()
          ..moveTo(0, size.height)
          ..cubicTo(
            size.width * .48,
            size.height * .98,
            size.width * .75,
            size.height * .91,
            size.width,
            size.height * .84,
          )
          ..lineTo(size.width, size.height)
          ..close();
    canvas.drawPath(bottomAccent, Paint()..color = const Color(0xFFB7ADFF));
    final bottom =
        Path()
          ..moveTo(size.width * .15, size.height)
          ..cubicTo(
            size.width * .56,
            size.height * .99,
            size.width * .84,
            size.height * .96,
            size.width,
            size.height * .89,
          )
          ..lineTo(size.width, size.height)
          ..close();
    canvas.drawPath(bottom, Paint()..color = const Color(0xFF603DF0));
  }

  @override
  bool shouldRepaint(_BackgroundPainter oldDelegate) => false;
}

class _BarcodePainter extends CustomPainter {
  const _BarcodePainter();

  @override
  void paint(Canvas canvas, Size size) {
    final paint =
        Paint()
          ..color = Colors.white
          ..strokeWidth = 2.4
          ..style = PaintingStyle.stroke;
    final brackets =
        Path()
          ..moveTo(size.width * .2, 0)
          ..lineTo(0, 0)
          ..lineTo(0, size.height)
          ..lineTo(size.width * .2, size.height)
          ..moveTo(size.width * .8, 0)
          ..lineTo(size.width, 0)
          ..lineTo(size.width, size.height)
          ..lineTo(size.width * .8, size.height);
    canvas.drawPath(brackets, paint);
    for (final bar in [
      (0.14, 2.0),
      (0.27, 3.5),
      (0.43, 1.5),
      (0.55, 2.5),
      (0.70, 4.0),
      (0.85, 1.8),
    ]) {
      canvas.drawLine(
        Offset(size.width * bar.$1, 5),
        Offset(size.width * bar.$1, size.height - 5),
        paint..strokeWidth = bar.$2,
      );
    }
  }

  @override
  bool shouldRepaint(_BarcodePainter oldDelegate) => false;
}
