import 'package:flutter/material.dart';

import 'main.dart';

import 'editors.dart';
import 'models.dart';
import 'store.dart';
import 'strings.dart';
import 'theme.dart';
import 'ui/common.dart';

class WeekScreen extends StatelessWidget {
  const WeekScreen({super.key, this.onOpenDay});

  final VoidCallback? onOpenDay;

  @override
  Widget build(BuildContext context) {
    final s = AppStrings.of(context);
    final state = AppScope.of(context);
    final week = state.week;

    return RefreshIndicator(
      color: Tokens.primary,
      backgroundColor: Tokens.ink800,
      onRefresh: () async {
        if (week != null) await state.loadWeek(week.start);
      },
      child: ListView(
        padding: const EdgeInsets.fromLTRB(18, 12, 18, 28),
        children: [
          Text(s('yourWeek'), style: Theme.of(context).textTheme.displaySmall),
          const SizedBox(height: 2),
          Text(
            week == null ? s('loading') : '${shortDate(week.start, s)} — ${shortDate(week.end, s)}',
            style: const TextStyle(fontSize: 13, color: Tokens.textMuted),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: OutlinedButton(
                  onPressed: week == null
                      ? null
                      : () => state.loadWeek(AppState.addDays(week.start, -7)),
                  child: const Icon(Icons.chevron_right_rounded, size: 18),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: OutlinedButton(
                  onPressed: () => state.loadWeek(AppState.startOfWeek(state.day?.date ?? state.todayDate())),
                  child: Text(s('week'), style: const TextStyle(fontSize: 12)),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: OutlinedButton(
                  onPressed: week == null
                      ? null
                      : () => state.loadWeek(AppState.addDays(week.start, 7)),
                  child: const Icon(Icons.chevron_left_rounded, size: 18),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          if (week == null)
            const Center(
              child: Padding(
                padding: EdgeInsets.only(top: 40),
                child: CircularProgressIndicator(color: Tokens.primary, strokeWidth: 2.2),
              ),
            )
          else
            ...week.days.map((day) => _WeekDayCard(day: day, s: s)),
        ],
      ),
    );
  }
}

class _WeekDayCard extends StatelessWidget {
  const _WeekDayCard({required this.day, required this.s});

  final WeekDay day;
  final S s;

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: day.isToday ? Tokens.primary.withValues(alpha: 0.09) : Colors.white.withValues(alpha: 0.03),
        borderRadius: BorderRadius.circular(Tokens.radiusMd),
        border: Border.all(
          color: day.isToday ? Tokens.primary.withValues(alpha: 0.4) : Tokens.line,
        ),
      ),
      child: Theme(
        data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 2),
          childrenPadding: const EdgeInsets.fromLTRB(14, 0, 14, 12),
          iconColor: Tokens.textDim,
          collapsedIconColor: Tokens.textDim,
          onExpansionChanged: (open) {
            if (open) state.loadDay(day.date);
          },
          title: Row(
            children: [
              Text(
                s.weekdaysShort[DateTime.parse(day.date).weekday % 7],
                style: TextStyle(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w600,
                  color: day.isToday ? Tokens.primary : Tokens.text,
                ),
              ),
              const SizedBox(width: 8),
              Text(
                shortDate(day.date, s),
                style: const TextStyle(fontSize: 11.5, color: Tokens.textDim),
              ),
              const Spacer(),
              if (day.plannedMinutes > 0)
                Tag(
                  label: formatMinutes(day.plannedMinutes, s),
                  color: Tokens.textMuted,
                  icon: Icons.schedule_rounded,
                ),
              const SizedBox(width: 6),
              Tag(label: '${day.blocks.length}', color: Tokens.primary, icon: Icons.grid_view_rounded),
            ],
          ),
          children: [
            if (day.blocks.isEmpty && day.tasks.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 10),
                child: Align(
                  alignment: AlignmentDirectional.centerStart,
                  child: Text(s('free'), style: const TextStyle(fontSize: 12, color: Tokens.textDim)),
                ),
              ),
            ...day.blocks.map((block) => BlockCard(
                  block: block,
                  s: s,
                  onTap: () => showBlockEditor(context, block: block),
                )),
            ...day.tasks.map((task) => TaskRow(
                  task: task,
                  s: s,
                  onToggle: () => AppScope.of(context).toggleTask(task),
                  onTap: () => showTaskEditor(context, task: task),
                )),
          ],
        ),
      ),
    );
  }
}

class TasksScreen extends StatefulWidget {
  const TasksScreen({super.key});

  @override
  State<TasksScreen> createState() => _TasksScreenState();
}

class _TasksScreenState extends State<TasksScreen> {
  String _filter = 'open';

  @override
  Widget build(BuildContext context) {
    final s = AppStrings.of(context);
    final state = AppScope.of(context);

    final visible = state.tasks.where((task) {
      return switch (_filter) {
        'done' => task.done,
        'overdue' => task.isOverdue,
        'all' => true,
        _ => !task.done,
      };
    }).toList()
      ..sort((a, b) => a.dueAt.compareTo(b.dueAt));

    return ListView(
      padding: const EdgeInsets.fromLTRB(18, 12, 18, 28),
      children: [
        Row(
          children: [
            Expanded(
              child: Text(s('tasks'), style: Theme.of(context).textTheme.displaySmall),
            ),
            IconButton(
              onPressed: () => showTaskEditor(context, date: state.day?.date),
              style: IconButton.styleFrom(
                backgroundColor: Tokens.primary,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.all(12),
              ),
              icon: const Icon(Icons.add_rounded, size: 20),
            ),
          ],
        ),
        const SizedBox(height: 14),
        Wrap(
          spacing: 8,
          children: [
            for (final entry in {
              'open': s('open'),
              'overdue': s('overdue'),
              'done': s('done'),
              'all': s('all'),
            }.entries)
              ChoiceChip(
                label: Text(entry.value),
                selected: _filter == entry.key,
                onSelected: (_) => setState(() => _filter = entry.key),
                selectedColor: Tokens.primary.withValues(alpha: 0.2),
                backgroundColor: Colors.white.withValues(alpha: 0.04),
                side: BorderSide(color: _filter == entry.key ? Tokens.primary.withValues(alpha: 0.5) : Tokens.line),
                labelStyle: TextStyle(
                  fontSize: 12,
                  color: _filter == entry.key ? const Color(0xFFDBE6FF) : Tokens.textMuted,
                ),
              ),
          ],
        ),
        const SizedBox(height: 16),
        SectionCard(
          padding: const EdgeInsets.fromLTRB(14, 6, 14, 10),
          child: visible.isEmpty
              ? EmptyState(
                  icon: Icons.inbox_rounded,
                  title: s('nothingPlanned'),
                  body: s('tasksDueToday'),
                  action: FilledButton(
                    onPressed: () => showTaskEditor(context, date: state.day?.date),
                    child: Text(s('addTask')),
                  ),
                )
              : Column(
                  children: visible
                      .map((task) => TaskRow(
                            task: task,
                            s: s,
                            onToggle: () => state.toggleTask(task),
                            onTap: () => showTaskEditor(context, task: task),
                          ))
                      .toList(),
                ),
        ),
      ],
    );
  }
}

class SettingsScreen extends StatefulWidget {
  const SettingsScreen({super.key});

  @override
  State<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends State<SettingsScreen> {
  final _server = TextEditingController();
  String? _serverError;
  bool _seeded = false;

  static const _zones = [
    'Africa/Cairo',
    'Asia/Riyadh',
    'Asia/Dubai',
    'Asia/Amman',
    'Africa/Casablanca',
    'Europe/London',
    'Europe/Paris',
    'America/New_York',
    'Asia/Tokyo',
    'UTC',
  ];

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (!_seeded) {
      _server.text = AppScope.of(context).baseUrl;
      _seeded = true;
    }
  }

  @override
  void dispose() {
    _server.dispose();
    super.dispose();
  }

  Future<void> _saveServer() async {
    final state = AppScope.of(context);
    final s = AppStrings.of(context);
    final saved = await state.setBaseUrl(_server.text);

    if (!mounted) return;
    setState(() => _serverError = saved ? null : s('serverInvalid'));

    if (saved) {
      _server.text = state.baseUrl;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(s('saved'))));
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = AppStrings.of(context);
    final state = AppScope.of(context);
    final user = state.user;

    return ListView(
      padding: const EdgeInsets.fromLTRB(18, 12, 18, 28),
      children: [
        Text(s('settings'), style: Theme.of(context).textTheme.displaySmall),
        const SizedBox(height: 18),
        SectionCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  CircleAvatar(
                    radius: 20,
                    backgroundColor: Tokens.primary.withValues(alpha: 0.9),
                    child: Text(
                      (user?.name ?? '?').characters.first,
                      style: const TextStyle(fontWeight: FontWeight.w600, color: Colors.white),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(user?.name ?? '', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600)),
                        Text(
                          user?.email ?? '',
                          style: const TextStyle(fontSize: 11.5, color: Tokens.textDim),
                          textDirection: TextDirection.ltr,
                        ),
                      ],
                    ),
                  ),
                  Tag(label: user?.plan.toUpperCase() ?? '', color: Tokens.primary),
                ],
              ),
              const Divider(height: 26),
              Text(s('timezone'), style: const TextStyle(fontSize: 12.5, color: Tokens.textMuted)),
              const SizedBox(height: 6),
              DropdownButtonFormField<String>(
                initialValue: _zones.contains(user?.timezone) ? user!.timezone : 'Africa/Cairo',
                items: _zones
                    .map((zone) => DropdownMenuItem(value: zone, child: Text(zone, style: const TextStyle(fontSize: 13))))
                    .toList(),
                onChanged: (value) {
                  if (value != null) state.updateProfile(timezone: value);
                },
              ),
              const SizedBox(height: 16),
              Text(s('language'), style: const TextStyle(fontSize: 12.5, color: Tokens.textMuted)),
              const SizedBox(height: 6),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () => state.updateProfile(locale: 'ar'),
                      style: OutlinedButton.styleFrom(
                        backgroundColor: state.locale == 'ar' ? Tokens.primary.withValues(alpha: 0.18) : null,
                      ),
                      child: const Text('العربية'),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () => state.updateProfile(locale: 'en'),
                      style: OutlinedButton.styleFrom(
                        backgroundColor: state.locale == 'en' ? Tokens.primary.withValues(alpha: 0.18) : null,
                      ),
                      child: const Text('English'),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        SectionCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.notifications_active_rounded, size: 17, color: Tokens.mint),
                  const SizedBox(width: 8),
                  Text(s('notifications'), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600)),
                ],
              ),
              const SizedBox(height: 8),
              Text(
                s('notificationsBody'),
                style: const TextStyle(fontSize: 12.5, color: Tokens.textMuted, height: 1.6),
              ),
              const SizedBox(height: 12),
              OutlinedButton.icon(
                onPressed: state.enableNotifications,
                icon: const Icon(Icons.notifications_rounded, size: 16),
                label: Text(s('enableNotifications')),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        SectionCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              TextField(
                controller: _server,
                textDirection: TextDirection.ltr,
                keyboardType: TextInputType.url,
                autocorrect: false,
                decoration: InputDecoration(
                  labelText: s('server'),
                  hintText: 'https://waqtak.wasmer.app',
                  errorText: _serverError,
                ),
                onSubmitted: (_) => _saveServer(),
              ),
              const SizedBox(height: 10),
              OutlinedButton.icon(
                onPressed: _saveServer,
                icon: const Icon(Icons.save_rounded, size: 16),
                label: Text(s('save')),
              ),
              const Divider(height: 26),
              OutlinedButton.icon(
                onPressed: state.logout,
                icon: const Icon(Icons.logout_rounded, size: 16),
                label: Text(s('signOut')),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
