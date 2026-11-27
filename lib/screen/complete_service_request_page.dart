import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../utils/theme_helper.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../models/service_request.dart';

class CompleteServiceRequestPage extends StatefulWidget {
  final ServiceRequest request;

  const CompleteServiceRequestPage({super.key, required this.request});

  @override
  State<CompleteServiceRequestPage> createState() => _CompleteServiceRequestPageState();
}

class _CompleteServiceRequestPageState extends State<CompleteServiceRequestPage> {
  final _formKey = GlobalKey<FormState>();

  late TextEditingController _problemController;
  late TextEditingController _problemDescController;
  late TextEditingController _diagnosisController;
  late TextEditingController _customerNotesController;
  late TextEditingController _internalNotesController;
  late TextEditingController _technicianNotesController;
  late TextEditingController _paidAmountController;

  String _paymentStatus = 'unpaid';
  String _paymentMethod = 'cash';

  bool _isSubmitting = false;

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  @override
  void initState() {
    super.initState();
    _problemController = TextEditingController(text: widget.request.problem ?? widget.request.problemDescription);
    _problemDescController = TextEditingController(text: widget.request.problemDescription ?? widget.request.problem);
    _diagnosisController = TextEditingController(text: widget.request.diagnosis);
    _customerNotesController = TextEditingController(text: widget.request.customerNotes);
    _internalNotesController = TextEditingController(text: widget.request.internalNotes);
    _technicianNotesController = TextEditingController(text: widget.request.technicianNotes);
    _paidAmountController = TextEditingController(text: '0');
  }

  @override
  void dispose() {
    _problemController.dispose();
    _problemDescController.dispose();
    _diagnosisController.dispose();
    _customerNotesController.dispose();
    _internalNotesController.dispose();
    _technicianNotesController.dispose();
    _paidAmountController.dispose();
    super.dispose();
  }

  Future<void> _submitCompletion() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    final messenger = ScaffoldMessenger.of(context);
    final navigator = Navigator.of(context);

    setState(() {
      _isSubmitting = true;
    });

    final problemVal = _problemController.text.trim();
    final problemDescVal = _problemDescController.text.trim();
    final diagnosisVal = _diagnosisController.text.trim();
    final customerNotesVal = _customerNotesController.text.trim();
    final internalNotesVal = _internalNotesController.text.trim();
    final technicianNotesVal = _technicianNotesController.text.trim();

    double paidAmountVal = 0.0;
    if (_paymentStatus == 'paid') {
      paidAmountVal = widget.request.price;
    } else if (_paymentStatus == 'partial') {
      paidAmountVal = double.tryParse(_paidAmountController.text.trim()) ?? 0.0;
    }
    final paymentMethodVal = _paymentStatus == 'unpaid' ? null : _paymentMethod;

    try {
      final updatedReq = ServiceRequest(
        localId: widget.request.localId,
        id: widget.request.id,
        businessId: widget.request.businessId,
        branchId: widget.request.branchId,
        serviceId: widget.request.serviceId,
        customerId: widget.request.customerId,
        requestNo: widget.request.requestNo,
        requestNumber: widget.request.requestNumber,
        requestedDate: widget.request.requestedDate,
        targetDate: widget.request.targetDate,
        status: 'completed',
        priority: widget.request.priority,
        complexityMultiplier: widget.request.complexityMultiplier,
        problem: problemVal,
        problemDescription: problemDescVal,
        diagnosis: diagnosisVal,
        customerNotes: customerNotesVal,
        internalNotes: internalNotesVal,
        technicianNotes: technicianNotesVal,
        createdBy: widget.request.createdBy,
        totalMaterialCost: widget.request.totalMaterialCost,
        totalServiceLaborCost: widget.request.totalServiceLaborCost,
        totalActualCost: widget.request.totalActualCost,
        totalSalesAmount: widget.request.totalSalesAmount,
        totalPaidAmount: paidAmountVal,
        totalDueAmount: widget.request.price - paidAmountVal,
        paymentStatus: _paymentStatus,
        paidAmount: paidAmountVal,
        paymentMethod: paymentMethodVal,
        isSynced: false,
      );

      // 1. Save locally to SQLite first
      await DatabaseHelper().saveServiceRequestLocally(updatedReq);

      // 2. Try syncing with backend API if online
      if (widget.request.id != null) {
        final reqMap = {
          'service_id': widget.request.serviceId,
          'branch_id': widget.request.branchId,
          'customer_id': widget.request.customerId,
          'priority': widget.request.priority?.toLowerCase() ?? 'medium',
          'problem': problemVal,
          'problem_description': problemDescVal,
          'diagnosis': diagnosisVal,
          'customer_notes': customerNotesVal,
          'internal_notes': internalNotesVal,
          'status': 'completed',
          'requested_date': widget.request.requestedDate?.toIso8601String() ?? DateTime.now().toIso8601String(),
          'complexity_multiplier': widget.request.complexityMultiplier ?? 1.0,
          'technician_notes': technicianNotesVal,
          'paid_amount': paidAmountVal,
          'payment_method': paymentMethodVal,
        };

        final apiResult = await ProductApiService.saveServiceRequestToBackend(
          requestData: reqMap,
          requestId: widget.request.id,
        );

        if (apiResult.isSuccess) {
          if (mounted) {
            messenger.showSnackBar(
              const SnackBar(
                content: Text('Ombi limekamilika na mauzo yamesajiliwa kikamilifu!'),
                backgroundColor: Colors.green,
                behavior: SnackBarBehavior.floating,
              ),
            );
          }
        } else {
          throw Exception(apiResult.message);
        }
      } else {
        if (mounted) {
          messenger.showSnackBar(
            const SnackBar(
              content: Text('Ombi limekamilishwa ndani ya kifaa (Offline)! Itasawazishwa mtandaoni baadaye.'),
              backgroundColor: Colors.orange,
              behavior: SnackBarBehavior.floating,
            ),
          );
        }
      }

      if (mounted) {
        navigator.pop(true); // Return true to indicate successful completion
      }
    } catch (e) {
      if (mounted) {
        messenger.showSnackBar(
          SnackBar(
            content: Text('Imeshindwa kukamilisha: $e'),
            backgroundColor: Colors.red,
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    } finally {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final currencyFormatter = NumberFormat('#,##0', 'en_US');
    final formattedDate = widget.request.requestedDate != null
        ? DateFormat('dd MMM yyyy hh:mm a').format(widget.request.requestedDate!)
        : 'N/A';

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
          'Kamilisha Ombi',
          style: TextStyle(color: _textColor, fontSize: 18, fontWeight: FontWeight.bold),
        ),
      ),
      body: SafeArea(
        child: Stack(
          children: [
            Form(
              key: _formKey,
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(16.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Request Summary Card
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: _cardColor,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: _dividerColor),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.02),
                            blurRadius: 10,
                            offset: const Offset(0, 4),
                          ),
                        ],
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                widget.request.requestNumber ?? widget.request.requestNo ?? 'SRV-00000',
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                  color: const Color(0xFF2563EB),
                                ),
                              ),
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                decoration: BoxDecoration(
                                  color: Colors.orange.withValues(alpha: 0.1),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: Text(
                                  widget.request.status ?? 'Pending',
                                  style: const TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold,
                                    color: Colors.orange,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 12),
                          _buildSummaryItem('Client/Mteja:', widget.request.customerNotes ?? 'Walk-in'),
                          _buildSummaryItem('Requested Date:', formattedDate),
                          _buildSummaryItem('Price/Gharama:', 'TZS ${currencyFormatter.format(widget.request.price)}'),
                        ],
                      ),
                    ),
                    const SizedBox(height: 24),
  
                    Text(
                      'Taarifa za Uchunguzi na Matengenezo',
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.bold,
                        color: _textColor,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Jaza ripoti ya kiufundi na matokeo ya uchunguzi.',
                      style: TextStyle(
                        fontSize: 12,
                        color: _textMuted,
                      ),
                    ),
                    const SizedBox(height: 16),
  
                    // Problem
                    _buildLabel('Problem / Tatizo la Kwanza *'),
                    TextFormField(
                      controller: _problemController,
                      style: TextStyle(color: _textColor, fontSize: 14),
                      decoration: _inputDecoration('Weka tatizo la huduma'),
                      validator: (val) {
                        if (val == null || val.trim().isEmpty) {
                          return 'Tafadhali jaza tatizo lililopo';
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 16),
  
                    // Problem Description
                    _buildLabel('Problem Description / Maelezo ya Tatizo'),
                    TextFormField(
                      controller: _problemDescController,
                      style: TextStyle(color: _textColor, fontSize: 14),
                      maxLines: 2,
                      decoration: _inputDecoration('Maelezo ya kina ya tatizo la mteja'),
                    ),
                    const SizedBox(height: 16),
  
                    // Diagnosis
                    _buildLabel('Diagnosis / Uchunguzi wa Fundi *'),
                    TextFormField(
                      controller: _diagnosisController,
                      style: TextStyle(color: _textColor, fontSize: 14),
                      maxLines: 3,
                      decoration: _inputDecoration('Uchunguzi na matokeo yaliyogundulika'),
                      validator: (val) {
                        if (val == null || val.trim().isEmpty) {
                          return 'Tafadhali jaza ripoti ya uchunguzi (diagnosis)';
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 16),
  
                    // Customer Notes
                    _buildLabel('Customer Notes / Ujumbe kwa Mteja'),
                    TextFormField(
                      controller: _customerNotesController,
                      style: TextStyle(color: _textColor, fontSize: 14),
                      maxLines: 2,
                      decoration: _inputDecoration('Ujumbe/Vidokezo vitakavyoonekana na mteja'),
                    ),
                    const SizedBox(height: 16),
  
                    // Internal Notes
                    _buildLabel('Internal Notes / Vidokezo vya Ndani'),
                    TextFormField(
                      controller: _internalNotesController,
                      style: TextStyle(color: _textColor, fontSize: 14),
                      maxLines: 2,
                      decoration: _inputDecoration('Vidokezo vya matumizi ya ndani pekee'),
                    ),
                    const SizedBox(height: 16),
  
                    // Technician Notes
                    _buildLabel('Technician Notes / Vidokezo vya Mafundi'),
                    TextFormField(
                      controller: _technicianNotesController,
                      style: TextStyle(color: _textColor, fontSize: 14),
                      maxLines: 2,
                      decoration: _inputDecoration('Maoni au ushauri wa fundi mkuu'),
                    ),
                    const SizedBox(height: 24),
                    const Divider(),
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        Icon(Icons.payment, color: Theme.of(context).primaryColor, size: 20),
                        const SizedBox(width: 8),
                        Text(
                          'Taarifa za Malipo / Payment Details',
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                            color: _textColor,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Weka taarifa za malipo kwa ajili ya mauzo yatakayoundwa kiotomatiki.',
                      style: TextStyle(
                        fontSize: 12,
                        color: _textMuted,
                      ),
                    ),
                    const SizedBox(height: 16),

                    // Payment Status Dropdown
                    _buildLabel('Hali ya Malipo / Payment Status *'),
                    DropdownButtonFormField<String>(
                      value: _paymentStatus,
                      dropdownColor: _cardColor,
                      decoration: _inputDecoration('Chagua hali ya malipo'),
                      style: TextStyle(color: _textColor, fontSize: 14),
                      items: const [
                        DropdownMenuItem(value: 'unpaid', child: Text('Unpaid / Haijalipwa (Deni)')),
                        DropdownMenuItem(value: 'partial', child: Text('Partial / Imelipwa Kiasi')),
                        DropdownMenuItem(value: 'paid', child: Text('Paid / Imelipwa Yote')),
                      ],
                      onChanged: (val) {
                        setState(() {
                          _paymentStatus = val ?? 'unpaid';
                          if (_paymentStatus == 'paid') {
                            _paidAmountController.text = widget.request.price.toStringAsFixed(0);
                          } else if (_paymentStatus == 'unpaid') {
                            _paidAmountController.text = '0';
                          } else {
                            _paidAmountController.text = '';
                          }
                        });
                      },
                    ),
                    const SizedBox(height: 16),

                    // Paid Amount (if partial)
                    if (_paymentStatus == 'partial') ...[
                      _buildLabel('Kiasi Kilicholipwa / Paid Amount (TZS) *'),
                      TextFormField(
                        controller: _paidAmountController,
                        style: TextStyle(color: _textColor, fontSize: 14),
                        keyboardType: const TextInputType.numberWithOptions(decimal: true),
                        decoration: _inputDecoration('Weka kiasi kilicholipwa'),
                        validator: (val) {
                          if (val == null || val.trim().isEmpty) {
                            return 'Tafadhali jaza kiasi kilicholipwa';
                          }
                          final amt = double.tryParse(val.trim());
                          if (amt == null || amt <= 0) {
                            return 'Weka kiasi halali zaidi ya 0';
                          }
                          if (amt >= widget.request.price) {
                            return 'Kiasi cha sehemu lazima kiwe chini ya bei ya huduma (${widget.request.price})';
                          }
                          return null;
                        },
                      ),
                      const SizedBox(height: 16),
                    ],

                    // Payment Method (if paid or partial)
                    if (_paymentStatus != 'unpaid') ...[
                      _buildLabel('Njia ya Malipo / Payment Method *'),
                      DropdownButtonFormField<String>(
                        value: _paymentMethod,
                        dropdownColor: _cardColor,
                        decoration: _inputDecoration('Chagua njia ya malipo'),
                        style: TextStyle(color: _textColor, fontSize: 14),
                        items: const [
                          DropdownMenuItem(value: 'cash', child: Text('Cash / Taslimu')),
                          DropdownMenuItem(value: 'mobile_money', child: Text('Mobile Money / TigoPesa, M-Pesa, etc.')),
                          DropdownMenuItem(value: 'bank', child: Text('Bank Transfer / Benki')),
                          DropdownMenuItem(value: 'card', child: Text('Card / Kadi')),
                        ],
                        onChanged: (val) {
                          setState(() {
                            _paymentMethod = val ?? 'cash';
                          });
                        },
                      ),
                      const SizedBox(height: 16),
                    ],
                    const SizedBox(height: 32),
  
                    // Submit Button
                    SizedBox(
                      width: double.infinity,
                      height: 50,
                      child: ElevatedButton(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF2563EB),
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          elevation: 0,
                        ),
                        onPressed: _isSubmitting ? null : _submitCompletion,
                        child: const Text(
                          'Hifadhi & Kamilisha Ombi',
                          style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
                        ),
                      ),
                    ),
                    const SizedBox(height: 80),
                  ],
                ),
              ),
            ),
            if (_isSubmitting)
              Container(
                color: Colors.black.withValues(alpha: 0.3),
                child: const Center(
                  child: CircularProgressIndicator(color: Color(0xFF2563EB)),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildSummaryItem(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6.0),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 120,
            child: Text(
              label,
              style: TextStyle(fontSize: 13, color: _textMuted, fontWeight: FontWeight.w500),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: TextStyle(fontSize: 13, color: _textColor, fontWeight: FontWeight.bold),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildLabel(String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6.0),
      child: Text(
        text,
        style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: _textColor),
      ),
    );
  }

  InputDecoration _inputDecoration(String hint) {
    return InputDecoration(
      hintText: hint,
      hintStyle: TextStyle(color: _textMuted, fontSize: 13),
      filled: true,
      fillColor: _cardColor,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: _dividerColor),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: _dividerColor),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Color(0xFF2563EB), width: 1.5),
      ),
      errorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Colors.red),
      ),
      focusedErrorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Colors.red, width: 1.5),
      ),
    );
  }
}
