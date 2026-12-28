import 'package:flutter/material.dart';

import '../api/api_client.dart';
import 'bed_board_screen.dart';
import 'lab_orders_screen.dart';
import 'login_screen.dart';
import 'medicines_screen.dart';
import 'opd_queue_screen.dart';
import 'patients_screen.dart';

/// Role permission map fetched from /auth/me — drives which tiles show.
class Session {
  Session._();
  static final Session instance = Session._();

  Map<String, dynamic>? permissions;
  String? role;

  bool can(String module, [String action = 'view']) {
    if (role == 'Super Admin') return true;
    final perms = permissions?[module];
    if (perms is List) return perms.contains(action);
    return false;
  }
}

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  @override
  void initState() {
    super.initState();
    _loadMe();
  }

  Future<void> _loadMe() async {
    try {
      final me = await ApiClient.instance.get('/auth/me');
      setState(() {
        Session.instance.role = me['role'];
        Session.instance.permissions = me['permissions'] is Map
            ? Map<String, dynamic>.from(me['permissions'])
            : null;
      });
    } catch (_) {/* keep defaults */}
  }

  Future<void> _logout() async {
    try {
      await ApiClient.instance.post('/auth/logout');
    } catch (_) {/* token may already be invalid */}
    await ApiClient.instance.clearToken();
    if (!mounted) return;
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => const LoginScreen()),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final tiles = <_Tile>[
      if (Session.instance.can('opd_tokens'))
        _Tile('OPD Queue', Icons.queue, const Color(0xFF0F766E), () => _push(const OpdQueueScreen())),
      if (Session.instance.can('patients'))
        _Tile('Patients', Icons.people, const Color(0xFF2563EB), () => _push(const PatientsScreen())),
      if (Session.instance.can('admissions') || Session.instance.can('beds'))
        _Tile('Bed Board', Icons.bed, const Color(0xFF7C3AED), () => _push(const BedBoardScreen())),
      if (Session.instance.can('medicines'))
        _Tile('Pharmacy', Icons.medication, const Color(0xFFDB2777), () => _push(const MedicinesScreen())),
      if (Session.instance.can('lab_orders'))
        _Tile('Laboratory', Icons.science, const Color(0xFF0891B2), () => _push(const LabOrdersScreen())),
    ];

    return Scaffold(
      appBar: AppBar(
        title: const Text('HIS Companion'),
        actions: [IconButton(icon: const Icon(Icons.logout), onPressed: _logout)],
      ),
      body: GridView.count(
        crossAxisCount: MediaQuery.of(context).size.width > 700 ? 4 : 2,
        padding: const EdgeInsets.all(16),
        mainAxisSpacing: 12,
        crossAxisSpacing: 12,
        childAspectRatio: 1.4,
        children: tiles.map((t) => Card(
          child: InkWell(
            onTap: t.onTap,
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(t.icon, size: 36, color: t.color),
                const SizedBox(height: 8),
                Text(t.label, style: const TextStyle(fontWeight: FontWeight.w600)),
              ],
            ),
          ),
        )).toList(),
      ),
    );
  }

  void _push(Widget screen) {
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => screen));
  }
}

class _Tile {
  _Tile(this.label, this.icon, this.color, this.onTap);
  final String label;
  final IconData icon;
  final Color color;
  final VoidCallback onTap;
}
