import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../utils/theme_helper.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';

class ServiceRecordsPage extends StatefulWidget {
  const ServiceRecordsPage({super.key});

  @override
  State<ServiceRecordsPage> createState() => _ServiceRecordsPageState();
}

class _ServiceRecordsPageState extends State<ServiceRecordsPage> {
  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  final TextEditingController _searchController = TextEditingController();
  String _searchQuery = '';
  List<Map<String, dynamic>> _records = [];
  List<Map<String, dynamic>> _services = [];
  List<Map<String, dynamic>> _customers = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadData();
    _searchController.addListener(() {
      setState(() {
        _searchQuery = _searchController.text.trim().toLowerCase();
      });
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    setState(() => _isLoading = true);
    try {
      final dbHelper = DatabaseHelper();
      final recs = await dbHelper.getServiceRecords();
      final svcs = await dbHelper.getServices();
      final custs = await dbHelper.getCustomers();

      setState(() {
        _records = recs;
        _services = svcs;
        _customers = custs.map((c) => c.toMap()).toList();
        _isLoading = false;
      });
    } catch (e) {
      setState(() => _isLoading = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error loading data: $e')),
      );
    }
  }

  Future<void> _syncRecords() async {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Syncing service records...'), backgroundColor: Color(0xFF2563EB)),
    );
    try {
      await ProductApiService.uploadUnsyncedServiceRecords();
      final result = await ProductApiService.fetchServiceRecordsFromBackend();
      if (result.isSuccess && result.data != null) {
        await DatabaseHelper().syncServiceRecordsFromBackend(result.data!);
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Service records synced successfully!'), backgroundColor: Colors.green),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Sync failed: ${result.message}'), backgroundColor: Colors.orange),
        );
      }
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Network error during sync: $e'), backgroundColor: Colors.red),
      );
    }
    _loadData();
  }

  String _getServiceName(int? serviceId) {
    if (serviceId == null) return 'Unknown Service';
    final svc = _services.firstWhere((s) => s['id'] == serviceId || s['local_id'] == serviceId, orElse: () => {});
    return svc['name'] ?? 'Unknown Service';
  }

  String _getCustomerName(int? customerId) {
    if (customerId == null) return 'Walk-in Customer';
    final cust = _customers.firstWhere((c) => c['id'] == customerId || c['local_id'] == customerId, orElse: () => {});
    return cust['name'] ?? 'Walk-in Customer';
  }

  List<Map<String, dynamic>> get _filteredRecords {
    if (_searchQuery.isEmpty) return _records;
    return _records.where((r) {
      final recordNo = (r['record_no'] ?? '').toString().toLowerCase();
      final workDone = (r['work_done'] ?? '').toString().toLowerCase();
      final customerName = _getCustomerName(r['customer_id']).toLowerCase();
      final serviceName = _getServiceName(r['service_id']).toLowerCase();

      return recordNo.contains(_searchQuery) ||
          workDone.contains(_searchQuery) ||
          customerName.contains(_searchQuery) ||
          serviceName.contains(_searchQuery);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        backgroundColor: _bgColor,
        elevation: 0,
        scrolledUnderElevation: 0,
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: _textColor),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          'Service Records',
          style: TextStyle(color: _textColor, fontSize: 20, fontWeight: FontWeight.bold),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.sync, color: Color(0xFF2563EB)),
            onPressed: _syncRecords,
          ),
          const SizedBox(width: 8),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: Color(0xFF2563EB)))
          : Column(
              children: [
                // Search Bar
                Padding(
                  padding: const EdgeInsets.all(16.0),
                  child: Container(
                    height: 48,
                    decoration: BoxDecoration(
                      color: _cardColor,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: _dividerColor.withValues(alpha: 0.15)),
                    ),
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: Row(
                      children: [
                        Icon(Icons.search, color: _textMuted, size: 20),
                        const SizedBox(width: 12),
                        Expanded(
                          child: TextField(
                            controller: _searchController,
                            style: TextStyle(color: _textColor, fontSize: 14),
                            decoration: InputDecoration(
                              hintText: 'Search Service Records...',
                              hintStyle: TextStyle(color: _textMuted, fontSize: 14),
                              border: InputBorder.none,
                              isDense: true,
                            ),
                          ),
                        ),
                        if (_searchQuery.isNotEmpty)
                          GestureDetector(
                            onTap: () => _searchController.clear(),
                            child: Icon(Icons.clear, color: _textMuted, size: 20),
                          ),
                      ],
                    ),
                  ),
                ),

                // Records List
                Expanded(
                  child: _filteredRecords.isEmpty
                      ? Center(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(Icons.assignment_outlined, size: 64, color: _textMuted.withValues(alpha: 0.5)),
                              const SizedBox(height: 16),
                              Text('No service records found', style: TextStyle(color: _textMuted, fontSize: 16)),
                            ],
                          ),
                        )
                      : ListView.builder(
                          padding: const EdgeInsets.symmetric(horizontal: 16),
                          itemCount: _filteredRecords.length,
                          itemBuilder: (context, index) {
                            final rec = _filteredRecords[index];
                            final serviceName = _getServiceName(rec['service_id']);
                            final customerName = _getCustomerName(rec['customer_id']);
                            final recordNo = rec['record_no'] ?? 'Draft Record';
                            final isSynced = rec['is_synced'] == 1;

                            // Date Format
                            String dateStr = 'No Date';
                            if (rec['started_at'] != null) {
                              try {
                                final dt = DateTime.parse(rec['started_at']);
                                dateStr = DateFormat('MMM dd, yyyy - hh:mm a').format(dt);
                              } catch (e) {
                                dateStr = rec['started_at'];
                              }
                            }

                            return Card(
                              color: _cardColor,
                              elevation: 0,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(16),
                                side: BorderSide(color: _dividerColor.withValues(alpha: 0.15)),
                              ),
                              margin: const EdgeInsets.only(bottom: 12),
                              child: InkWell(
                                borderRadius: BorderRadius.circular(16),
                                onTap: () => _viewRecordDetails(rec),
                                child: Padding(
                                  padding: const EdgeInsets.all(16.0),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                        children: [
                                          Text(
                                            recordNo,
                                            style: TextStyle(
                                              color: const Color(0xFF2563EB),
                                              fontWeight: FontWeight.bold,
                                              fontSize: 14,
                                            ),
                                          ),
                                          Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                            decoration: BoxDecoration(
                                              color: isSynced ? Colors.green.withValues(alpha: 0.1) : Colors.orange.withValues(alpha: 0.1),
                                              borderRadius: BorderRadius.circular(6),
                                            ),
                                            child: Row(
                                              mainAxisSize: MainAxisSize.min,
                                              children: [
                                                Icon(
                                                  isSynced ? Icons.cloud_done : Icons.cloud_off,
                                                  size: 10,
                                                  color: isSynced ? Colors.green : Colors.orange,
                                                ),
                                                const SizedBox(width: 4),
                                                Text(
                                                  isSynced ? 'Synced' : 'Pending',
                                                  style: TextStyle(
                                                    color: isSynced ? Colors.green : Colors.orange,
                                                    fontSize: 10,
                                                    fontWeight: FontWeight.bold,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 12),
                                      Text(
                                        serviceName,
                                        style: TextStyle(color: _textColor, fontWeight: FontWeight.bold, fontSize: 16),
                                      ),
                                      const SizedBox(height: 6),
                                      Row(
                                        children: [
                                          Icon(Icons.person_outline, size: 14, color: _textMuted),
                                          const SizedBox(width: 6),
                                          Text(customerName, style: TextStyle(color: _textMuted, fontSize: 13)),
                                        ],
                                      ),
                                      const SizedBox(height: 6),
                                      Row(
                                        children: [
                                          Icon(Icons.access_time_filled_outlined, size: 14, color: _textMuted),
                                          const SizedBox(width: 6),
                                          Text(dateStr, style: TextStyle(color: _textMuted, fontSize: 13)),
                                        ],
                                      ),
                                      if (rec['work_done'] != null && rec['work_done'].toString().isNotEmpty) ...[
                                        const SizedBox(height: 10),
                                        Divider(color: _dividerColor.withValues(alpha: 0.15), height: 1),
                                        const SizedBox(height: 10),
                                        Text(
                                          'Work Done: ${rec['work_done']}',
                                          style: TextStyle(color: _textColor.withValues(alpha: 0.8), fontSize: 13),
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis,
                                        ),
                                      ],
                                    ],
                                  ),
                                ),
                              ),
                            );
                          },
                        ),
                ),
              ],
            ),
      floatingActionButton: FloatingActionButton.extended(heroTag: null, 
        onPressed: () => _openRecordForm(),
        backgroundColor: const Color(0xFF2563EB),
        icon: const Icon(Icons.add, color: Colors.white),
        label: const Text('New Record', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
      ),
    );
  }

  void _viewRecordDetails(Map<String, dynamic> record) {
    final serviceName = _getServiceName(record['service_id']);
    final customerName = _getCustomerName(record['customer_id']);

    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: _cardColor,
        title: Text(record['record_no'] ?? 'Record Details', style: TextStyle(color: _textColor, fontWeight: FontWeight.bold)),
        content: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              _buildDetailRow('Service', serviceName),
              _buildDetailRow('Customer', customerName),
              _buildDetailRow('Started At', record['started_at'] ?? 'N/A'),
              _buildDetailRow('Completed At', record['completed_at'] ?? 'N/A'),
              _buildDetailRow('Before Condition', record['before_condition'] ?? 'N/A'),
              _buildDetailRow('Work Done', record['work_done'] ?? 'N/A'),
              _buildDetailRow('Findings', record['findings'] ?? 'N/A'),
              _buildDetailRow('Recommendations', record['recommendations'] ?? 'N/A'),
              _buildDetailRow('After Condition', record['after_condition'] ?? 'N/A'),
              _buildDetailRow('Next Service Date', record['next_service_date'] ?? 'N/A'),
              _buildDetailRow('Note', record['note'] ?? 'N/A'),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Close', style: TextStyle(color: Color(0xFF2563EB))),
          ),
        ],
      ),
    );
  }

  Widget _buildDetailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label.toUpperCase(),
            style: TextStyle(color: _textMuted, fontSize: 10, fontWeight: FontWeight.bold, letterSpacing: 0.5),
          ),
          const SizedBox(height: 2),
          Text(
            value,
            style: TextStyle(color: _textColor, fontSize: 14),
          ),
        ],
      ),
    );
  }

  void _openRecordForm() {
    int? selectedServiceId = _services.isNotEmpty ? (_services.first['id'] ?? _services.first['local_id']) : null;
    int? selectedCustomerId = _customers.isNotEmpty ? (_customers.first['id'] ?? _customers.first['local_id']) : null;
    final workDoneController = TextEditingController();
    final beforeController = TextEditingController();
    final findingsController = TextEditingController();
    final recommendationsController = TextEditingController();
    final afterController = TextEditingController();
    final noteController = TextEditingController();

    DateTime startedAt = DateTime.now();
    DateTime completedAt = DateTime.now().add(const Duration(hours: 1));
    DateTime? nextServiceDate;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) => StatefulBuilder(
        builder: (context, setModalState) => Container(
          padding: EdgeInsets.only(
            left: 20,
            right: 20,
            top: 20,
            bottom: MediaQuery.of(context).viewInsets.bottom + 30,
          ),
          decoration: BoxDecoration(
            color: _cardColor,
            borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
          ),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    decoration: BoxDecoration(
                      color: _dividerColor,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ),
                const SizedBox(height: 20),
                Text(
                  'Add Service Record',
                  style: TextStyle(color: _textColor, fontSize: 18, fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 16),

                // Customer Dropdown
                Text('Customer', style: TextStyle(color: _textColor, fontWeight: FontWeight.bold, fontSize: 14)),
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: _dividerColor),
                  ),
                  child: DropdownButtonHideUnderline(
                    child: DropdownButton<int>(
                      dropdownColor: _cardColor,
                      isExpanded: true,
                      value: selectedCustomerId,
                      items: _customers.map((c) {
                        final id = c['id'] ?? c['local_id'] as int;
                        return DropdownMenuItem<int>(
                          value: id,
                          child: Text(c['name'] ?? '', style: TextStyle(color: _textColor)),
                        );
                      }).toList(),
                      onChanged: (val) {
                        setModalState(() {
                          selectedCustomerId = val;
                        });
                      },
                    ),
                  ),
                ),
                const SizedBox(height: 12),

                // Service Dropdown
                Text('Service Offered', style: TextStyle(color: _textColor, fontWeight: FontWeight.bold, fontSize: 14)),
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: _dividerColor),
                  ),
                  child: DropdownButtonHideUnderline(
                    child: DropdownButton<int>(
                      dropdownColor: _cardColor,
                      isExpanded: true,
                      value: selectedServiceId,
                      items: _services.map((s) {
                        final id = s['id'] ?? s['local_id'] as int;
                        return DropdownMenuItem<int>(
                          value: id,
                          child: Text(s['name'] ?? '', style: TextStyle(color: _textColor)),
                        );
                      }).toList(),
                      onChanged: (val) {
                        setModalState(() {
                          selectedServiceId = val;
                        });
                      },
                    ),
                  ),
                ),
                const SizedBox(height: 16),

                // Date Time Pickers
                Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Started At', style: TextStyle(color: _textMuted, fontSize: 12)),
                          const SizedBox(height: 6),
                          InkWell(
                            onTap: () async {
                              final date = await showDatePicker(
                                context: context,
                                initialDate: startedAt,
                                firstDate: DateTime(2025),
                                lastDate: DateTime(2030),
                              );
                              if (date != null) {
                                final time = await showTimePicker(
                                  context: context,
                                  initialTime: TimeOfDay.fromDateTime(startedAt),
                                );
                                if (time != null) {
                                  setModalState(() {
                                    startedAt = DateTime(date.year, date.month, date.day, time.hour, time.minute);
                                  });
                                }
                              }
                            },
                            child: Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                border: Border.all(color: _dividerColor),
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: Text(DateFormat('yyyy-MM-dd HH:mm').format(startedAt), style: TextStyle(color: _textColor)),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Completed At', style: TextStyle(color: _textMuted, fontSize: 12)),
                          const SizedBox(height: 6),
                          InkWell(
                            onTap: () async {
                              final date = await showDatePicker(
                                context: context,
                                initialDate: completedAt,
                                firstDate: DateTime(2025),
                                lastDate: DateTime(2030),
                              );
                              if (date != null) {
                                final time = await showTimePicker(
                                  context: context,
                                  initialTime: TimeOfDay.fromDateTime(completedAt),
                                );
                                if (time != null) {
                                  setModalState(() {
                                    completedAt = DateTime(date.year, date.month, date.day, time.hour, time.minute);
                                  });
                                }
                              }
                            },
                            child: Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                border: Border.all(color: _dividerColor),
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: Text(DateFormat('yyyy-MM-dd HH:mm').format(completedAt), style: TextStyle(color: _textColor)),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),

                TextField(
                  controller: beforeController,
                  style: TextStyle(color: _textColor),
                  decoration: InputDecoration(
                    labelText: 'Before Condition',
                    labelStyle: TextStyle(color: _textMuted),
                    enabledBorder: OutlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                    focusedBorder: const OutlineInputBorder(borderSide: BorderSide(color: Color(0xFF2563EB))),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: workDoneController,
                  style: TextStyle(color: _textColor),
                  decoration: InputDecoration(
                    labelText: 'Work Done',
                    labelStyle: TextStyle(color: _textMuted),
                    enabledBorder: OutlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                    focusedBorder: const OutlineInputBorder(borderSide: BorderSide(color: Color(0xFF2563EB))),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: findingsController,
                  style: TextStyle(color: _textColor),
                  decoration: InputDecoration(
                    labelText: 'Findings',
                    labelStyle: TextStyle(color: _textMuted),
                    enabledBorder: OutlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                    focusedBorder: const OutlineInputBorder(borderSide: BorderSide(color: Color(0xFF2563EB))),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: recommendationsController,
                  style: TextStyle(color: _textColor),
                  decoration: InputDecoration(
                    labelText: 'Recommendations',
                    labelStyle: TextStyle(color: _textMuted),
                    enabledBorder: OutlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                    focusedBorder: const OutlineInputBorder(borderSide: BorderSide(color: Color(0xFF2563EB))),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: afterController,
                  style: TextStyle(color: _textColor),
                  decoration: InputDecoration(
                    labelText: 'After Condition',
                    labelStyle: TextStyle(color: _textMuted),
                    enabledBorder: OutlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                    focusedBorder: const OutlineInputBorder(borderSide: BorderSide(color: Color(0xFF2563EB))),
                  ),
                ),
                const SizedBox(height: 12),
                // Next Service Date
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Next Service Date (Optional)', style: TextStyle(color: _textMuted, fontSize: 12)),
                    const SizedBox(height: 6),
                    InkWell(
                      onTap: () async {
                        final date = await showDatePicker(
                          context: context,
                          initialDate: nextServiceDate ?? DateTime.now().add(const Duration(days: 30)),
                          firstDate: DateTime.now(),
                          lastDate: DateTime(2030),
                        );
                        if (date != null) {
                          setModalState(() {
                            nextServiceDate = date;
                          });
                        }
                      },
                      child: Container(
                        padding: const EdgeInsets.all(12),
                        width: double.infinity,
                        decoration: BoxDecoration(
                          border: Border.all(color: _dividerColor),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          nextServiceDate == null ? 'Select Date' : DateFormat('yyyy-MM-dd').format(nextServiceDate!),
                          style: TextStyle(color: nextServiceDate == null ? _textMuted : _textColor),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: noteController,
                  style: TextStyle(color: _textColor),
                  decoration: InputDecoration(
                    labelText: 'Note / Comment (Optional)',
                    labelStyle: TextStyle(color: _textMuted),
                    enabledBorder: OutlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                    focusedBorder: const OutlineInputBorder(borderSide: BorderSide(color: Color(0xFF2563EB))),
                  ),
                ),
                const SizedBox(height: 24),

                SizedBox(
                  width: double.infinity,
                  height: 48,
                  child: ElevatedButton(
                    onPressed: () async {
                      if (selectedServiceId == null || selectedCustomerId == null) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(content: Text('Please select both Customer and Service'), backgroundColor: Colors.red),
                        );
                        return;
                      }

                      Navigator.pop(context);
                      setState(() => _isLoading = true);

                      final branch = await DatabaseHelper().getBranch();
                      final branchId = branch?.id ?? 1;

                      final recordData = {
                        'service_id': selectedServiceId,
                        'customer_id': selectedCustomerId,
                        'branch_id': branchId,
                        'started_at': startedAt.toIso8601String(),
                        'completed_at': completedAt.toIso8601String(),
                        'actual_duration': completedAt.difference(startedAt).inMinutes,
                        'before_condition': beforeController.text.trim(),
                        'work_done': workDoneController.text.trim(),
                        'findings': findingsController.text.trim(),
                        'recommendations': recommendationsController.text.trim(),
                        'after_condition': afterController.text.trim(),
                        'next_service_date': nextServiceDate != null ? DateFormat('yyyy-MM-dd').format(nextServiceDate!) : null,
                        'note': noteController.text.trim(),
                        'status': 'completed',
                      };

                      // 1. Save locally
                      final localId = await DatabaseHelper().saveServiceRecordLocally(recordData);

                      // 2. Upload to backend asynchronously
                      try {
                        final uploadData = {
                          'service_id': selectedServiceId,
                          'customer_id': selectedCustomerId,
                          'branch_id': branchId,
                          'started_at': startedAt.toIso8601String(),
                          'completed_at': completedAt.toIso8601String(),
                          'before_condition': beforeController.text.trim(),
                          'work_done': workDoneController.text.trim(),
                          'findings': findingsController.text.trim(),
                          'recommendations': recommendationsController.text.trim(),
                          'after_condition': afterController.text.trim(),
                          'next_service_date': nextServiceDate != null ? DateFormat('yyyy-MM-dd').format(nextServiceDate!) : null,
                          'note': noteController.text.trim(),
                        };

                        final result = await ProductApiService.saveServiceRecordToBackend(recordData: uploadData);
                        if (result.isSuccess && result.data != null) {
                          final remoteId = result.data!['id'] as int?;
                          final recordNo = result.data!['record_no']?.toString() ?? '';
                          if (remoteId != null) {
                            await DatabaseHelper().markServiceRecordAsSynced(localId, remoteId, recordNo);
                          }
                        }
                      } catch (e) {
                        // Fail silently
                      }

                      _loadData();
                    },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF2563EB),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    child: const Text('Save Record', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
