/// Data models that mirror the API resources exactly. Times arrive as ISO-8601
/// UTC instants plus the local wall clock the user typed, and the app renders
/// the local one so a phone in another zone never shifts the plan.
class AppUser {
  AppUser({
    required this.id,
    required this.name,
    required this.email,
    required this.timezone,
    required this.locale,
    this.role = 'user',
    this.plan = 'free',
    this.status = 'active',
  });

  final int id;
  final String name;
  final String email;
  final String timezone;
  final String locale;
  final String role;
  final String plan;
  final String status;

  bool get isAdmin => role == 'admin';

  factory AppUser.fromJson(Map<String, dynamic> json) => AppUser(
        id: json['id'] as int,
        name: (json['name'] ?? '') as String,
        email: (json['email'] ?? '') as String,
        timezone: (json['timezone'] ?? 'Africa/Cairo') as String,
        locale: (json['locale'] ?? 'ar') as String,
        role: (json['role'] ?? 'user') as String,
        plan: (json['plan'] ?? 'free') as String,
        status: (json['status'] ?? 'active') as String,
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'email': email,
        'timezone': timezone,
        'locale': locale,
        'role': role,
        'plan': plan,
        'status': status,
      };

  AppUser copyWith({String? name, String? timezone, String? locale}) => AppUser(
        id: id,
        name: name ?? this.name,
        email: email,
        timezone: timezone ?? this.timezone,
        locale: locale ?? this.locale,
        role: role,
        plan: plan,
        status: status,
      );
}

class Category {
  Category({required this.id, required this.name, required this.color, this.icon = 'tag'});

  final int id;
  final String name;
  final String color;
  final String icon;

  factory Category.fromJson(Map<String, dynamic> json) => Category(
        id: json['id'] as int,
        name: (json['name'] ?? '') as String,
        color: (json['color'] ?? '#5B8CFF') as String,
        icon: (json['icon'] ?? 'tag') as String,
      );

  Map<String, dynamic> toJson() => {'id': id, 'name': name, 'color': color, 'icon': icon};
}

class TimeBlock {
  TimeBlock({
    required this.id,
    required this.title,
    required this.date,
    required this.startTime,
    required this.endTime,
    required this.startsAt,
    required this.endsAt,
    this.notes,
    this.category,
    this.categoryId,
    this.reminderLeadMinutes = 10,
    this.recurrence = 'none',
    this.recurrenceDays,
    this.seriesId,
    this.durationMinutes = 0,
  });

  final int id;
  final String title;
  final String? notes;
  final String date;
  final String startTime;
  final String endTime;
  final DateTime startsAt;
  final DateTime endsAt;
  final Category? category;
  final int? categoryId;
  final int reminderLeadMinutes;
  final String recurrence;
  final List<int>? recurrenceDays;
  final String? seriesId;
  final int durationMinutes;

  bool get repeats => recurrence != 'none';

  bool isNow([DateTime? at]) {
    final now = at ?? DateTime.now().toUtc();
    return startsAt.isBefore(now) && endsAt.isAfter(now);
  }

  bool get isPast => endsAt.isBefore(DateTime.now().toUtc());

  factory TimeBlock.fromJson(Map<String, dynamic> json) => TimeBlock(
        id: json['id'] as int,
        title: (json['title'] ?? '') as String,
        notes: json['notes'] as String?,
        date: (json['date'] ?? '') as String,
        startTime: (json['start_time'] ?? '00:00') as String,
        endTime: (json['end_time'] ?? '00:00') as String,
        startsAt: DateTime.parse(json['starts_at'] as String).toUtc(),
        endsAt: DateTime.parse(json['ends_at'] as String).toUtc(),
        category: json['category'] == null
            ? null
            : Category.fromJson(json['category'] as Map<String, dynamic>),
        categoryId: json['category_id'] as int?,
        reminderLeadMinutes: (json['reminder_lead_minutes'] ?? 10) as int,
        recurrence: (json['recurrence'] ?? 'none') as String,
        recurrenceDays: (json['recurrence_days'] as List?)?.map((e) => e as int).toList(),
        seriesId: json['series_id'] as String?,
        durationMinutes: (json['duration_minutes'] ?? 0) as int,
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'title': title,
        'notes': notes,
        'date': date,
        'start_time': startTime,
        'end_time': endTime,
        'starts_at': startsAt.toIso8601String(),
        'ends_at': endsAt.toIso8601String(),
        'category': category?.toJson(),
        'category_id': categoryId,
        'reminder_lead_minutes': reminderLeadMinutes,
        'recurrence': recurrence,
        'recurrence_days': recurrenceDays,
        'series_id': seriesId,
        'duration_minutes': durationMinutes,
      };
}

class Task {
  Task({
    required this.id,
    required this.title,
    required this.dueDate,
    required this.dueTime,
    required this.dueAt,
    this.notes,
    this.priority = 'normal',
    this.done = false,
    this.completedAt,
    this.completionNote,
    this.category,
    this.categoryId,
    this.reminderLeadMinutes = 30,
    this.recurrence = 'none',
    this.seriesId,
  });

  final int id;
  final String title;
  final String? notes;
  final String dueDate;
  final String dueTime;
  final DateTime dueAt;
  final String priority;
  final bool done;
  final DateTime? completedAt;
  final String? completionNote;
  final Category? category;
  final int? categoryId;
  final int reminderLeadMinutes;
  final String recurrence;
  final String? seriesId;

  bool get isOverdue => !done && dueAt.isBefore(DateTime.now().toUtc());

  factory Task.fromJson(Map<String, dynamic> json) => Task(
        id: json['id'] as int,
        title: (json['title'] ?? '') as String,
        notes: json['notes'] as String?,
        dueDate: (json['due_date'] ?? '') as String,
        dueTime: (json['due_time'] ?? '00:00') as String,
        dueAt: DateTime.parse(json['due_at'] as String).toUtc(),
        priority: (json['priority'] ?? 'normal') as String,
        done: (json['done'] ?? false) as bool,
        completedAt: json['completed_at'] == null ? null : DateTime.parse(json['completed_at'] as String),
        completionNote: json['completion_note'] as String?,
        category: json['category'] == null
            ? null
            : Category.fromJson(json['category'] as Map<String, dynamic>),
        categoryId: json['category_id'] as int?,
        reminderLeadMinutes: (json['reminder_lead_minutes'] ?? 30) as int,
        recurrence: (json['recurrence'] ?? 'none') as String,
        seriesId: json['series_id'] as String?,
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'title': title,
        'notes': notes,
        'due_date': dueDate,
        'due_time': dueTime,
        'due_at': dueAt.toIso8601String(),
        'priority': priority,
        'done': done,
        'completed_at': completedAt?.toIso8601String(),
        'completion_note': completionNote,
        'category': category?.toJson(),
        'category_id': categoryId,
        'reminder_lead_minutes': reminderLeadMinutes,
        'recurrence': recurrence,
        'series_id': seriesId,
      };
}

class DayData {
  DayData({
    required this.date,
    required this.timezone,
    required this.blocks,
    required this.tasks,
    required this.summary,
  });

  final String date;
  final String timezone;
  final List<TimeBlock> blocks;
  final List<Task> tasks;
  final Map<String, dynamic> summary;

  TimeBlock? get currentBlock {
    for (final block in blocks) {
      if (block.isNow()) return block;
    }
    return null;
  }

  TimeBlock? get nextBlock {
    final now = DateTime.now().toUtc();
    for (final block in blocks) {
      if (block.startsAt.isAfter(now)) return block;
    }
    return null;
  }

  int get plannedMinutes =>
      blocks.fold(0, (sum, block) => sum + (block.durationMinutes == 0
          ? block.endsAt.difference(block.startsAt).inMinutes
          : block.durationMinutes));

  factory DayData.fromJson(Map<String, dynamic> json) => DayData(
        date: (json['date'] ?? '') as String,
        timezone: (json['timezone'] ?? 'Africa/Cairo') as String,
        blocks: ((json['blocks'] ?? []) as List)
            .map((e) => TimeBlock.fromJson(e as Map<String, dynamic>))
            .toList(),
        tasks: ((json['tasks'] ?? []) as List)
            .map((e) => Task.fromJson(e as Map<String, dynamic>))
            .toList(),
        summary: (json['summary'] ?? <String, dynamic>{}) as Map<String, dynamic>,
      );

  Map<String, dynamic> toJson() => {
        'date': date,
        'timezone': timezone,
        'blocks': blocks.map((e) => e.toJson()).toList(),
        'tasks': tasks.map((e) => e.toJson()).toList(),
        'summary': summary,
      };
}

class WeekDay {
  WeekDay({
    required this.date,
    required this.dayOfWeek,
    required this.isToday,
    required this.blocks,
    required this.tasks,
  });

  final String date;
  final int dayOfWeek;
  final bool isToday;
  final List<TimeBlock> blocks;
  final List<Task> tasks;

  int get plannedMinutes => blocks.fold(
        0,
        (sum, block) => sum +
            (block.durationMinutes == 0
                ? block.endsAt.difference(block.startsAt).inMinutes
                : block.durationMinutes),
      );

  factory WeekDay.fromJson(Map<String, dynamic> json) => WeekDay(
        date: (json['date'] ?? '') as String,
        dayOfWeek: (json['day_of_week'] ?? 1) as int,
        isToday: (json['is_today'] ?? false) as bool,
        blocks: ((json['blocks'] ?? []) as List)
            .map((e) => TimeBlock.fromJson(e as Map<String, dynamic>))
            .toList(),
        tasks: ((json['tasks'] ?? []) as List)
            .map((e) => Task.fromJson(e as Map<String, dynamic>))
            .toList(),
      );

  Map<String, dynamic> toJson() => {
        'date': date,
        'day_of_week': dayOfWeek,
        'is_today': isToday,
        'blocks': blocks.map((e) => e.toJson()).toList(),
        'tasks': tasks.map((e) => e.toJson()).toList(),
      };
}

class WeekData {
  WeekData({required this.start, required this.end, required this.days});

  final String start;
  final String end;
  final List<WeekDay> days;

  factory WeekData.fromJson(Map<String, dynamic> json) => WeekData(
        start: (json['start'] ?? '') as String,
        end: (json['end'] ?? '') as String,
        days: ((json['days'] ?? []) as List)
            .map((e) => WeekDay.fromJson(e as Map<String, dynamic>))
            .toList(),
      );

  Map<String, dynamic> toJson() => {
        'start': start,
        'end': end,
        'days': days.map((e) => e.toJson()).toList(),
      };
}
