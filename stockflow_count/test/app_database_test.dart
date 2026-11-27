import 'package:drift/drift.dart';
import 'package:drift/native.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_count/data/local/app_database.dart';

void main() {
  late AppDatabase database;

  setUp(() {
    database = AppDatabase.forTesting(NativeDatabase.memory());
  });

  tearDown(() => database.close());

  test('creates the five requested tables', () async {
    final rows =
        await database
            .customSelect("SELECT name FROM sqlite_master WHERE type = 'table'")
            .get();
    expect(
      rows.map((row) => row.read<String>('name')),
      containsAll([
        'local_users',
        'local_projects',
        'local_products',
        'count_entries',
        'sync_outbox',
      ]),
    );
  });

  test(
    'stores fractional counts with UUIDs and pending outbox defaults',
    () async {
      await database
          .into(database.localProjects)
          .insert(
            LocalProjectsCompanion.insert(
              id: const Value(1),
              clientName: 'Client',
              branchName: 'Branch',
              projectName: 'Stock count',
              status: 'active',
            ),
          );
      await database
          .into(database.localProducts)
          .insert(
            LocalProductsCompanion.insert(
              id: const Value(10),
              projectId: 1,
              productName: 'Rice',
              unit: 'kg',
            ),
          );
      await database
          .into(database.countEntries)
          .insert(
            CountEntriesCompanion.insert(
              projectId: 1,
              productId: 10,
              quantity: 2.5,
              zoneId: 1,
              deviceId: 'device-1',
            ),
          );
      final entry = await database.select(database.countEntries).getSingle();
      expect(
        entry.id,
        matches(
          RegExp(
            r'^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$',
          ),
        ),
      );
      expect(entry.quantity, 2.5);
      expect(entry.syncStatus, 'pending');
      await database
          .into(database.syncOutbox)
          .insert(
            SyncOutboxCompanion.insert(entryId: entry.id, eventType: 'create'),
          );
      final event = await database.select(database.syncOutbox).getSingle();
      expect(event.status, 'pending');
      expect(event.retryCount, 0);
    },
  );

  test('rejects outbox events for missing entries', () async {
    await expectLater(
      database
          .into(database.syncOutbox)
          .insert(
            SyncOutboxCompanion.insert(entryId: 'missing', eventType: 'create'),
          ),
      throwsA(isA<SqliteException>()),
    );
  });
}
