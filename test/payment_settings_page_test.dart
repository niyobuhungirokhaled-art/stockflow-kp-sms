import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/models/api_result.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import 'package:stockflow_kp/screen/payment_settings_page.dart';

void main() {
  testWidgets('uses the selected Swahili language for fields and errors', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        locale: const Locale('sw'),
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        home: PaymentSettingsPage(
          loadSettings: () async => ApiResult.success({}),
          saveSettings:
              (_) async => ApiResult.failure(
                'Could not connect.',
                errorDetails: 'connection',
              ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Mipangilio ya Malipo'), findsOneWidget);
    expect(find.text('Jina la Benki'), findsOneWidget);
    expect(find.text('Mitandao Inayokubalika'), findsOneWidget);
    expect(find.text('Save Changes'), findsNothing);
    await tester.tap(find.text('Hifadhi Mabadiliko'));
    await tester.pumpAndSettle();
    expect(
      find.text(
        'Imeshindikana kuunganisha. Angalia muunganisho wako kisha ujaribu tena.',
      ),
      findsOneWidget,
    );
    expect(find.text('Could not connect.'), findsNothing);
  });

  testWidgets(
    'loads and saves payment details, preserving account leading zeros',
    (tester) async {
      Map<String, String>? saved;
      await tester.pumpWidget(
        MaterialApp(
          localizationsDelegates: AppLocalizations.localizationsDelegates,
          supportedLocales: AppLocalizations.supportedLocales,
          home: PaymentSettingsPage(
            loadSettings:
                () async => ApiResult.success({
                  'lipa_namba': '5544332',
                  'bank_account_number': '0150123456700',
                }),
            saveSettings: (fields) async {
              saved = fields;
              return ApiResult.success(fields);
            },
          ),
        ),
      );
      await tester.pumpAndSettle();
      expect(
        tester
            .widget<TextFormField>(
              find.byKey(const ValueKey('bank_account_number')),
            )
            .controller!
            .text,
        '0150123456700',
      );
      await tester.enterText(
        find.byKey(const ValueKey('lipa_namba')),
        ' 123456 ',
      );
      final save = find.text('Save Changes');
      await tester.ensureVisible(save);
      await tester.tap(save);
      await tester.pumpAndSettle();
      expect(saved!['lipa_namba'], '123456');
      expect(saved!['bank_account_number'], '0150123456700');
      expect(saved!.length, 7);
      expect(find.text('Payment settings saved.'), findsOneWidget);
    },
  );

  testWidgets('blocks saving when loading fails and offers retry', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        home: PaymentSettingsPage(
          loadSettings: () async => ApiResult.failure('Could not connect.'),
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Retry'), findsOneWidget);
    expect(find.text('Save Changes'), findsNothing);
  });
}
