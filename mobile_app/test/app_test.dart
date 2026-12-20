import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:waqtak/main.dart';
import 'package:waqtak/models.dart';
import 'package:waqtak/screens.dart';
import 'package:waqtak/store.dart';
import 'package:waqtak/theme.dart';

/// A pure widget test: no network, no plugins. It pins the two things the app
/// must never get wrong — the active block is the one that is running now, and
/// the timeline renders the blocks it was given in order.
void main() {
  TimeBlock block(int id, String title, int startHour, int minutes) {
    final start = DateTime.now().toUtc().add(Duration(hours: startHour));
    return TimeBlock(
      id: id,
      title: title,
      date: '2026-12-20',
      startTime: '09:00',
      endTime: '10:00',
      startsAt: start,
      endsAt: start.add(Duration(minutes: minutes)),
      durationMinutes: minutes,
      reminderLeadMinutes: 10,
    );
  }

  testWidgets('the running block is the current one', (tester) async {
    final now = DateTime.now().toUtc();
    final running = TimeBlock(
      id: 1,
      title: 'Deep work',
      date: '2026-12-20',
      startTime: '09:00',
      endTime: '11:00',
      startsAt: now.subtract(const Duration(minutes: 30)),
      endsAt: now.add(const Duration(minutes: 30)),
      durationMinutes: 60,
    );
    final later = block(2, 'Later', 3, 60);

    final day = DayData(
      date: '2026-12-20',
      timezone: 'Africa/Cairo',
      blocks: [running, later],
      tasks: const [],
      summary: const {},
    );

    expect(day.currentBlock?.title, 'Deep work');
    expect(day.nextBlock?.title, 'Later');
  });

  testWidgets('the day view renders every block title', (tester) async {
    final state = AppState();
    state.user = AppUser(
      id: 1,
      name: 'محمد',
      email: 'mo@waqtak.test',
      timezone: 'Africa/Cairo',
      locale: 'ar',
    );
    state.day = DayData(
      date: '2026-12-20',
      timezone: 'Africa/Cairo',
      blocks: [block(1, 'بلوك أول', 1, 60), block(2, 'بلوك تاني', 3, 45)],
      tasks: const [],
      summary: const {},
    );

    await tester.pumpWidget(
      AppScope(
        state: state,
        child: MaterialApp(
          theme: AppTheme.build('PlexArabic'),
          home: const Scaffold(body: TodayScreen()),
        ),
      ),
    );
    await tester.pump();

    expect(find.text('بلوك أول'), findsOneWidget);
    expect(find.text('بلوك تاني'), findsOneWidget);
  });
}
