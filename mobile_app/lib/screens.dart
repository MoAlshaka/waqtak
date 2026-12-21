import 'package:flutter/material.dart';

import 'main.dart';

import 'editors.dart';
import 'screens2.dart';
import 'models.dart';
import 'strings.dart';
import 'theme.dart';
import 'ui/common.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _email = TextEditingController(text: 'mo@waqtak.test');
  final _password = TextEditingController(text: 'password');
  final _name = TextEditingController();
  final _server = TextEditingController();
  bool _registering = false;
  String? _error;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final state = AppScope.of(context);
    if (_server.text.isEmpty) _server.text = state.baseUrl;
  }

  Future<void> _submit() async {
    final state = AppScope.of(context);
    final s = AppStrings.of(context);
    setState(() => _error = null);

    // Signing in always uses the stored address (or the compiled default), so the
    // screen works on a first run with nothing saved. Only registration offers the
    // field, because that is where someone sets up a self-hosted server.
    if (_registering) {
      final saved = await state.setBaseUrl(_server.text);
      if (!saved) {
        if (!mounted) return;
        setState(() => _error = s('serverInvalid'));
        return;
      }
    }

    final error = _registering
        ? await state.register(_name.text.trim(), _email.text.trim(), _password.text, 'Africa/Cairo')
        : await state.login(_email.text.trim(), _password.text);

    if (!mounted) return;
    setState(() => _error = error);
  }

  @override
  Widget build(BuildContext context) {
    final s = AppStrings.of(context);
    final state = AppScope.of(context);

    return Scaffold(
      backgroundColor: Tokens.ink950,
      body: AppBackdrop(
        child: SafeArea(
          child: ListView(
            padding: const EdgeInsets.fromLTRB(22, 40, 22, 32),
            children: [
              Row(
                children: [
                  Container(
                    width: 46,
                    height: 46,
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(14),
                      gradient: const LinearGradient(colors: [Tokens.primary, Tokens.primary2]),
                    ),
                    child: const Icon(Icons.view_agenda_rounded, color: Colors.white, size: 22),
                  ),
                  const SizedBox(width: 12),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(s('appName'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700)),
                      Text(s('tagline'), style: const TextStyle(fontSize: 11.5, color: Tokens.textDim)),
                    ],
                  ),
                ],
              ),
              const SizedBox(height: 44),
              Text(
                s(_registering ? 'signUp' : 'welcomeBack'),
                style: const TextStyle(fontSize: 30, fontWeight: FontWeight.w700, letterSpacing: -0.6),
              ),
              const SizedBox(height: 8),
              Text(
                s('tagline'),
                style: const TextStyle(fontSize: 13.5, color: Tokens.textMuted),
              ),
              const SizedBox(height: 26),
              if (_error != null)
                Container(
                  margin: const EdgeInsets.only(bottom: 14),
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                  decoration: BoxDecoration(
                    color: Tokens.rose.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(Tokens.radiusSm),
                    border: Border.all(color: Tokens.rose.withValues(alpha: 0.35)),
                  ),
                  child: Text(
                    s(_error!),
                    style: const TextStyle(fontSize: 12.5, color: Color(0xFFFFC9D4)),
                  ),
                ),
              if (_registering) ...[
                TextField(
                  controller: _name,
                  textInputAction: TextInputAction.next,
                  decoration: InputDecoration(labelText: s('name')),
                ),
                const SizedBox(height: 12),
              ],
              TextField(
                controller: _email,
                keyboardType: TextInputType.emailAddress,
                textInputAction: TextInputAction.next,
                textDirection: TextDirection.ltr,
                decoration: InputDecoration(labelText: s('email')),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _password,
                obscureText: true,
                textDirection: TextDirection.ltr,
                decoration: InputDecoration(labelText: s('password')),
              ),
              if (_registering) ...[
                const SizedBox(height: 12),
                TextField(
                  controller: _server,
                  textDirection: TextDirection.ltr,
                  keyboardType: TextInputType.url,
                  decoration: InputDecoration(
                    labelText: s('server'),
                    hintText: 'https://waqtak.wasmer.app',
                    helperText: s('serverInvalid'),
                  ),
                ),
              ],
              const SizedBox(height: 22),
              FilledButton(
                onPressed: state.loading ? null : _submit,
                child: state.loading
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                      )
                    : Text(s(_registering ? 'signUp' : 'signIn')),
              ),
              const SizedBox(height: 16),
              TextButton(
                onPressed: () => setState(() => _registering = !_registering),
                child: Text(
                  _registering ? s('haveAccount') : s('noAccount'),
                  style: const TextStyle(color: Tokens.textMuted, fontSize: 13),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  @override
  Widget build(BuildContext context) {
    final s = AppStrings.of(context);
    final state = AppScope.of(context);

    final screens = [
      TodayScreen(onOpenWeek: () => setState(() => _index = 1)),
      WeekScreen(onOpenDay: () => setState(() => _index = 0)),
      TasksScreen(),
      SettingsScreen(),
    ];

    return Scaffold(
      backgroundColor: Tokens.ink950,
      body: AppBackdrop(
        child: SafeArea(
          bottom: false,
          child: Column(
            children: [
              if (state.offline) _OfflineBar(text: s('offline')),
              Expanded(child: screens[_index]),
            ],
          ),
        ),
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (value) => setState(() => _index = value),
        destinations: [
          NavigationDestination(icon: const Icon(Icons.today_rounded), label: s('today')),
          NavigationDestination(icon: const Icon(Icons.view_week_rounded), label: s('week')),
          NavigationDestination(icon: const Icon(Icons.check_circle_outline_rounded), label: s('tasks')),
          NavigationDestination(icon: const Icon(Icons.settings_rounded), label: s('settings')),
        ],
      ),
    );
  }
}

class _OfflineBar extends StatelessWidget {
  const _OfflineBar({required this.text});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      color: Tokens.amber.withValues(alpha: 0.14),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Row(
        children: [
          const Icon(Icons.cloud_off_rounded, size: 14, color: Tokens.amber),
          const SizedBox(width: 8),
          Expanded(child: Text(text, style: const TextStyle(fontSize: 11.5, color: Tokens.amber))),
        ],
      ),
    );
  }
}

class TodayScreen extends StatelessWidget {
  const TodayScreen({super.key, this.onOpenWeek});

  final VoidCallback? onOpenWeek;

  @override
  Widget build(BuildContext context) {
    final s = AppStrings.of(context);
    final state = AppScope.of(context);
    final day = state.day;

    return RefreshIndicator(
      color: Tokens.primary,
      backgroundColor: Tokens.ink800,
      onRefresh: state.refreshAll,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(18, 12, 18, 28),
        children: [
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(s('yourDay'), style: Theme.of(context).textTheme.displaySmall),
                    const SizedBox(height: 2),
                    Text(
                      day == null ? s('loading') : dateLabel(day.date, s),
                      style: const TextStyle(fontSize: 13, color: Tokens.textMuted),
                    ),
                  ],
                ),
              ),
              IconButton(
                onPressed: () => showBlockEditor(context, date: day?.date ?? state.todayDate()),
                style: IconButton.styleFrom(
                  backgroundColor: Tokens.primary,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.all(12),
                ),
                icon: const Icon(Icons.add_rounded, size: 20),
              ),
            ],
          ),
          const SizedBox(height: 18),
          if (day != null) ...[
            _NowBar(day: day, s: s),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: StatTile(
                    label: s('blocksToday'),
                    value: '${day.blocks.length}',
                    icon: Icons.grid_view_rounded,
                    tone: Tokens.primary,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: StatTile(
                    label: s('planned'),
                    value: formatMinutes(day.plannedMinutes, s),
                    icon: Icons.schedule_rounded,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: StatTile(
                    label: s('doneTasks'),
                    value: '${day.tasks.where((t) => t.done).length}',
                    icon: Icons.check_rounded,
                    tone: Tokens.mint,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: StatTile(
                    label: s('overdue'),
                    value: '${day.tasks.where((t) => t.isOverdue).length}',
                    icon: Icons.error_outline_rounded,
                    tone: day.tasks.any((t) => t.isOverdue) ? Tokens.amber : null,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 22),
            SectionCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.timeline_rounded, size: 17, color: Tokens.primary),
                      const SizedBox(width: 8),
                      Text(s('today'), style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w600)),
                      const Spacer(),
                      if (onOpenWeek != null)
                        TextButton(
                          onPressed: onOpenWeek,
                          child: Text(s('week'), style: const TextStyle(fontSize: 12, color: Tokens.primary)),
                        ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  if (day.blocks.isEmpty)
                    EmptyState(
                      icon: Icons.calendar_today_rounded,
                      title: s('nothingPlanned'),
                      body: s('nothingPlannedBody'),
                      action: FilledButton(
                        onPressed: () => showBlockEditor(context, date: day.date),
                        child: Text(s('addBlock')),
                      ),
                    )
                  else
                    ...day.blocks.map(
                      (block) => BlockCard(
                        block: block,
                        s: s,
                        onTap: () => showBlockEditor(context, block: block),
                      ),
                    ),
                ],
              ),
            ),
            const SizedBox(height: 16),
            SectionCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.task_alt_rounded, size: 17, color: Tokens.mint),
                      const SizedBox(width: 8),
                      Text(s('tasksDueToday'), style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w600)),
                    ],
                  ),
                  const SizedBox(height: 6),
                  if (day.tasks.isEmpty)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      child: Text(
                        s('noTasksToday'),
                        style: const TextStyle(fontSize: 12.5, color: Tokens.textDim),
                      ),
                    )
                  else
                    ...day.tasks.map(
                      (task) => TaskRow(
                        task: task,
                        s: s,
                        onToggle: () => state.toggleTask(task),
                        onTap: () => showTaskEditor(context, task: task),
                      ),
                    ),
                  const SizedBox(height: 8),
                  OutlinedButton.icon(
                    onPressed: () => showTaskEditor(context, date: day.date),
                    icon: const Icon(Icons.add_rounded, size: 16),
                    label: Text(s('addTask')),
                  ),
                ],
              ),
            ),
          ] else
            const Center(
              child: Padding(
                padding: EdgeInsets.only(top: 60),
                child: CircularProgressIndicator(color: Tokens.primary, strokeWidth: 2.2),
              ),
            ),
        ],
      ),
    );
  }
}

class _NowBar extends StatelessWidget {
  const _NowBar({required this.day, required this.s});

  final DayData day;
  final S s;

  @override
  Widget build(BuildContext context) {
    final current = day.currentBlock;
    final next = day.nextBlock;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(Tokens.radiusMd),
        color: Tokens.mint.withValues(alpha: 0.1),
        border: Border.all(color: Tokens.mint.withValues(alpha: 0.3)),
      ),
      child: Row(
        children: [
          Container(
            width: 8,
            height: 8,
            decoration: const BoxDecoration(color: Tokens.mint, shape: BoxShape.circle),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: current != null
                ? Text.rich(
                    TextSpan(
                      children: [
                        TextSpan(text: '${s('now')}: ', style: const TextStyle(color: Tokens.textMuted)),
                        TextSpan(
                          text: current.title,
                          style: const TextStyle(fontWeight: FontWeight.w600),
                        ),
                        TextSpan(
                          // LTR marks keep a time range reading start→end in Arabic.
                          text: '  \u202A${current.startTime}–${current.endTime}\u202C',
                          style: const TextStyle(color: Tokens.textDim, fontSize: 12),
                        ),
                      ],
                    ),
                    style: const TextStyle(fontSize: 12.5),
                  )
                : Text(
                    next != null
                        ? '${s('freeNow')} · ${s('upNext')}: ${next.title} (${next.startTime})'
                        : s('nothingPlanned'),
                    style: const TextStyle(fontSize: 12.5, color: Tokens.textMuted),
                  ),
          ),
        ],
      ),
    );
  }
}
