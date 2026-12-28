import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/models.dart';

/// Bed board — ward-grouped bed status with admitted patient names.
class BedBoardScreen extends StatefulWidget {
  const BedBoardScreen({super.key});

  @override
  State<BedBoardScreen> createState() => _BedBoardScreenState();
}

class _BedBoardScreenState extends State<BedBoardScreen> {
  List<WardBoard> _wards = [];
  Map<String, dynamic> _stats = {};
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ApiClient.instance.get('/ipd/beds');
      setState(() {
        _stats = Map<String, dynamic>.from(res['stats'] ?? {});
        _wards = (res['wards'] as List? ?? [])
            .whereType<Map>()
            .map((w) => WardBoard.fromJson(Map<String, dynamic>.from(w)))
            .toList();
      });
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(() => _error = 'Failed to load bed board.');
    } finally {
      setState(() => _loading = false);
    }
  }

  Color _bedColor(String status) => switch (status) {
        'available' => Colors.green,
        'occupied' => Colors.red,
        _ => Colors.grey,
      };

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Bed Board'),
        actions: [IconButton(icon: const Icon(Icons.refresh), onPressed: _load)],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(12),
                    children: [
                      Wrap(spacing: 8, children: [
                        _stat('Total', _stats['total_beds']),
                        _stat('Available', _stats['available'], Colors.green),
                        _stat('Occupied', _stats['occupied'], Colors.red),
                        _stat('Admitted', _stats['admitted'], Colors.blue),
                      ]),
                      const SizedBox(height: 12),
                      ..._wards.map((w) => Card(
                            child: Padding(
                              padding: const EdgeInsets.all(12),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text('${w.name} (${w.type ?? 'ward'})',
                                      style: const TextStyle(fontWeight: FontWeight.bold)),
                                  const SizedBox(height: 8),
                                  Wrap(
                                    spacing: 8,
                                    runSpacing: 8,
                                    children: w.beds.map((b) => Tooltip(
                                      message: b.patientName ?? b.status,
                                      child: Chip(
                                        avatar: Icon(
                                          b.status == 'available' ? Icons.check : Icons.close,
                                          size: 16,
                                          color: Colors.white,
                                        ),
                                        label: Text(b.patientName ?? b.bedNo,
                                            style: const TextStyle(color: Colors.white, fontSize: 12)),
                                        backgroundColor: _bedColor(b.status),
                                      ),
                                    )).toList(),
                                  ),
                                ],
                              ),
                            ),
                          )),
                    ],
                  ),
                ),
    );
  }

  Widget _stat(String label, dynamic value, [Color? color]) => Chip(
        label: Text('$label: ${value ?? 0}',
            style: TextStyle(color: color ?? Colors.black87, fontWeight: FontWeight.w600)),
        backgroundColor: (color ?? Colors.grey).withValues(alpha: .12),
      );
}
