import 'dart:io';

import 'package:drift/drift.dart';
import 'package:drift/native.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:path_provider/path_provider.dart';
import 'package:uuid/uuid.dart';

part 'app_database.g.dart';

class LocalUsers extends Table {
  IntColumn get id => integer()();
  TextColumn get name => text()();
  TextColumn get role => text()();

  @override
  Set<Column> get primaryKey => {id};
}

class LocalProjects extends Table {
  IntColumn get id => integer()();
  TextColumn get clientName => text()();
  TextColumn get branchName => text()();
  TextColumn get projectName => text()();
  TextColumn get status => text()();

  @override
  Set<Column> get primaryKey => {id};
}

class LocalProducts extends Table {
  IntColumn get id => integer()();
  IntColumn get projectId => integer().references(LocalProjects, #id)();
  TextColumn get productName => text()();
  TextColumn get barcode => text().nullable()();
  TextColumn get sku => text().nullable()();
  TextColumn get unit => text()();

  @override
  Set<Column> get primaryKey => {id};
}

class CountEntries extends Table {
  TextColumn get id => text().clientDefault(() => const Uuid().v4())();
  IntColumn get projectId => integer().references(LocalProjects, #id)();
  IntColumn get productId => integer().references(LocalProducts, #id)();
  RealColumn get quantity => real()();
  IntColumn get zoneId => integer()();
  TextColumn get deviceId => text()();
  TextColumn get syncStatus => text().withDefault(const Constant('pending'))();

  @override
  Set<Column> get primaryKey => {id};
}

class SyncOutbox extends Table {
  @override
  String get tableName => 'sync_outbox';

  IntColumn get id => integer().autoIncrement()();
  TextColumn get entryId => text().references(CountEntries, #id)();
  TextColumn get eventType => text()();
  TextColumn get status => text().withDefault(const Constant('pending'))();
  IntColumn get retryCount => integer().withDefault(const Constant(0))();
}

@DriftDatabase(
  tables: [LocalUsers, LocalProjects, LocalProducts, CountEntries, SyncOutbox],
)
class AppDatabase extends _$AppDatabase {
  AppDatabase() : super(_openConnection());

  AppDatabase.forTesting(super.executor);

  @override
  int get schemaVersion => 1;

  @override
  MigrationStrategy get migration => MigrationStrategy(
    beforeOpen: (details) async {
      await customStatement('PRAGMA foreign_keys = ON');
    },
  );
}

LazyDatabase _openConnection() => LazyDatabase(() async {
  final directory = await getApplicationDocumentsDirectory();
  final file = File('${directory.path}/stockflow_count.sqlite');
  return NativeDatabase.createInBackground(file);
});

final appDatabaseProvider = Provider<AppDatabase>((ref) {
  final database = AppDatabase();
  ref.onDispose(() => database.close());
  return database;
});
