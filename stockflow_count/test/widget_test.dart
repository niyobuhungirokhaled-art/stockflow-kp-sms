import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:stockflow_count/main.dart';
import 'package:stockflow_count/services/api_service.dart';

class FakeApiService extends ApiService {
  bool fail = false;
  @override
  Future<CountUser> login(String email, String password) async {
    if (fail) throw const ApiException('Email au password si sahihi.');
    return const CountUser(
      name: 'Asha',
      email: 'asha@example.test',
      role: 'counter',
      employeeCode: 'KP001',
    );
  }
}

void main() {
  setUp(() => FlutterSecureStorage.setMockInitialValues({}));

  testWidgets(
    'Login validates required fields and toggles password visibility',
    (tester) async {
      await tester.pumpWidget(const MyApp());
      await tester.pumpAndSettle();
      expect(find.text('StockFlow Count'), findsOneWidget);
      await tester.tap(find.text('Login'));
      await tester.pump();
      expect(find.text('Enter your email'), findsOneWidget);
      expect(find.text('Enter your password'), findsOneWidget);
      await tester.enterText(find.byType(TextFormField).last, 'secret');
      expect(
        tester.widget<EditableText>(find.byType(EditableText).last).obscureText,
        isTrue,
      );
      await tester.tap(find.byTooltip('Show password'));
      await tester.pump();
      expect(
        tester.widget<EditableText>(find.byType(EditableText).last).obscureText,
        isFalse,
      );
    },
  );

  testWidgets('Only successful authentication calls onLogin', (tester) async {
    final api = FakeApiService()..fail = true;
    CountUser? loggedIn;
    await tester.pumpWidget(
      MaterialApp(
        home: LoginPage(api: api, onLogin: (user) => loggedIn = user),
      ),
    );
    await tester.enterText(
      find.byType(TextFormField).first,
      'asha@example.test',
    );
    await tester.enterText(find.byType(TextFormField).last, 'password123');
    await tester.ensureVisible(find.text('Login'));
    await tester.tap(find.text('Login'));
    await tester.pumpAndSettle();
    expect(loggedIn, isNull);
    expect(find.text('Email au password si sahihi.'), findsOneWidget);
    api.fail = false;
    await tester.tap(find.text('Login'));
    await tester.pumpAndSettle();
    expect(loggedIn?.employeeCode, 'KP001');
  });
}
