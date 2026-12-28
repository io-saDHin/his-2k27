/// Lightweight models mirroring the /api/v1 JSON resources.
/// Fields not needed by the app are omitted; unknown keys are ignored.

class Patient {
  Patient({required this.id, required this.patientNo, required this.fullName,
      this.gender, this.dob, this.phone, this.bloodGroup});

  final int id;
  final String patientNo;
  final String fullName;
  final String? gender;
  final String? dob;
  final String? phone;
  final String? bloodGroup;

  factory Patient.fromJson(Map<String, dynamic> j) => Patient(
        id: j['id'],
        patientNo: j['patient_no'] ?? '',
        fullName: j['full_name'] ?? '',
        gender: j['gender'],
        dob: j['dob'],
        phone: j['phone'],
        bloodGroup: j['blood_group'],
      );
}

class OpdToken {
  OpdToken({required this.id, required this.tokenNo, required this.status,
      this.emergency = false, this.patient, this.doctorName, this.visitId,
      this.queueStatus});

  final int id;
  final String tokenNo;
  final String status;
  final bool emergency;
  final Patient? patient;
  final String? doctorName;
  final int? visitId;
  final String? queueStatus;

  factory OpdToken.fromJson(Map<String, dynamic> j) => OpdToken(
        id: j['id'],
        tokenNo: j['token_no'] ?? '',
        status: j['status'] ?? '',
        emergency: j['emergency'] == true,
        patient: j['patient'] is Map ? Patient.fromJson(j['patient']) : null,
        doctorName: j['doctor'] is Map ? j['doctor']['name'] : null,
        visitId: j['visit'] is Map ? j['visit']['id'] : null,
        queueStatus: j['visit'] is Map ? j['visit']['queue_status'] : null,
      );
}

class Visit {
  Visit({required this.id, required this.visitDate, this.queueStatus,
      this.chiefComplaint, this.vitals = const {}, this.patient,
      this.doctorName});

  final int id;
  final String visitDate;
  final String? queueStatus;
  final String? chiefComplaint;
  final Map<String, dynamic> vitals;
  final Patient? patient;
  final String? doctorName;

  factory Visit.fromJson(Map<String, dynamic> j) => Visit(
        id: j['id'],
        visitDate: j['visit_date'] ?? '',
        queueStatus: j['queue_status'],
        chiefComplaint: j['chief_complaint'],
        vitals: j['vitals'] is Map ? Map<String, dynamic>.from(j['vitals']) : {},
        patient: j['patient'] is Map ? Patient.fromJson(j['patient']) : null,
        doctorName: j['doctor'] is Map ? j['doctor']['name'] : null,
      );
}

class Medicine {
  Medicine({required this.id, required this.name, this.unit, this.price,
      this.stockQty, this.reorderLevel});

  final int id;
  final String name;
  final String? unit;
  final double? price;
  final int? stockQty;
  final int? reorderLevel;

  bool get lowStock =>
      stockQty != null && reorderLevel != null && stockQty! <= reorderLevel!;

  factory Medicine.fromJson(Map<String, dynamic> j) => Medicine(
        id: j['id'],
        name: j['name'] ?? '',
        unit: j['unit'],
        price: j['price'] == null ? null : double.tryParse('${j['price']}'),
        stockQty: j['stock_qty'],
        reorderLevel: j['reorder_level'],
      );
}

class LabOrder {
  LabOrder({required this.id, required this.orderNo, required this.status,
      this.patientName, this.tests = const [], this.results = const []});

  final int id;
  final String orderNo;
  final String status;
  final String? patientName;
  final List<String> tests;
  final List<Map<String, dynamic>> results;

  factory LabOrder.fromJson(Map<String, dynamic> j) => LabOrder(
        id: j['id'],
        orderNo: j['order_no'] ?? '',
        status: j['status'] ?? '',
        patientName: j['patient'] is Map ? j['patient']['full_name'] : null,
        tests: (j['tests'] as List? ?? [])
            .map((t) => t is Map ? (t['test'] ?? '') : '')
            .where((s) => s.toString().isNotEmpty)
            .map((s) => s.toString())
            .toList(),
        results: (j['results'] as List? ?? [])
            .whereType<Map>()
            .map((r) => Map<String, dynamic>.from(r))
            .toList(),
      );
}

class BedInfo {
  BedInfo({required this.id, required this.bedNo, required this.status,
      this.patientName});

  final int id;
  final String bedNo;
  final String status;
  final String? patientName;

  factory BedInfo.fromJson(Map<String, dynamic> j) => BedInfo(
        id: j['id'],
        bedNo: j['bed_no'] ?? '',
        status: j['status'] ?? '',
        patientName: j['patient'] is Map ? j['patient']['full_name'] : null,
      );
}

class WardBoard {
  WardBoard({required this.id, required this.name, this.type, this.beds = const []});

  final int id;
  final String name;
  final String? type;
  final List<BedInfo> beds;

  factory WardBoard.fromJson(Map<String, dynamic> j) => WardBoard(
        id: j['id'],
        name: j['name'] ?? '',
        type: j['type'],
        beds: (j['beds'] as List? ?? [])
            .whereType<Map>()
            .map((b) => BedInfo.fromJson(Map<String, dynamic>.from(b)))
            .toList(),
      );
}
