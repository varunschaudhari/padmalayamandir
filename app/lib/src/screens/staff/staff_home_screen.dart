import 'package:flutter/material.dart';

import '../../../l10n/app_localizations.dart';
import '../../api.dart';
import '../../app_state.dart';
import '../../data.dart';
import '../../widgets.dart';
import 'bookings_tab.dart';
import 'donations_tab.dart';
import 'festivals_tab.dart';
import 'timings_tab.dart';

/// The temple office: one tab per screen this staff member may use.
class StaffHomeScreen extends StatelessWidget {
  const StaffHomeScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final state = AppScope.of(context);
    final staff = state.staff;
    if (staff == null) return const SizedBox.shrink();

    final tabs = <(String, IconData, Widget)>[
      if (staff.canBookings) (t.tabBookings, Icons.local_florist, const BookingsTab()),
      if (staff.canDonations) (t.tabDonations, Icons.currency_rupee, const DonationsTab()),
      if (staff.canEdit) (t.tabTimings, Icons.schedule, const TimingsTab()),
      if (staff.canEdit) (t.tabFestivals, Icons.event, const FestivalsTab()),
    ];

    Future<void> signOut() async {
      final navigator = Navigator.of(context);
      try {
        await state.api.logout();
      } on ApiException {
        // Signing out on the phone matters most; the website password may already be gone.
      }
      await state.setStaff(null);
      navigator.pop();
    }

    return DefaultTabController(
      length: tabs.length,
      child: Scaffold(
        appBar: AppBar(
          title: Text(t.templeOffice),
          actions: [
            IconButton(tooltip: t.signOut, icon: const Icon(Icons.logout), onPressed: signOut),
          ],
          bottom: TabBar(
            isScrollable: tabs.length > 3,
            tabs: [for (final (label, icon, _) in tabs) Tab(text: label, icon: Icon(icon))],
          ),
        ),
        body: TabBarView(children: [for (final (_, _, body) in tabs) body]),
      ),
    );
  }
}

/// Shared handling for staff requests: a 401 means the app password was
/// revoked on the website, so sign out on the phone too.
Future<void> handleStaffError(BuildContext context, Object error) async {
  final t = L.of(context);
  if (error is ApiException && error.status == 401) {
    await AppScope.read(context).setStaff(null);
    DataCache.instance.clear();
    if (!context.mounted) return;
    showMessage(context, t.sessionEnded);
    Navigator.of(context).popUntil((route) => route.isFirst);
    return;
  }
  showMessage(context, errorMessage(context, error));
}
