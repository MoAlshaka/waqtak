/// Minimal two-language string table. Keeping it as a plain map means the app
/// has no codegen step and the Arabic copy sits next to the English.
class S {
  S(this.locale);

  final String locale;

  bool get isArabic => locale == 'ar';

  static const Map<String, Map<String, String>> _values = {
    'appName': {'ar': 'وقتك', 'en': 'Waqtak'},
    'tagline': {'ar': 'وقتك، بلوكات', 'en': 'Your time, in blocks'},
    'today': {'ar': 'النهاردة', 'en': 'Today'},
    'week': {'ar': 'الأسبوع', 'en': 'Week'},
    'tasks': {'ar': 'المهام', 'en': 'Tasks'},
    'settings': {'ar': 'الإعدادات', 'en': 'Settings'},
    'yourDay': {'ar': 'يومك', 'en': 'Your day'},
    'yourWeek': {'ar': 'أسبوعك', 'en': 'Your week'},
    'signIn': {'ar': 'تسجيل الدخول', 'en': 'Sign in'},
    'signUp': {'ar': 'إنشاء حساب', 'en': 'Create account'},
    'email': {'ar': 'البريد الإلكتروني', 'en': 'Email'},
    'password': {'ar': 'كلمة السر', 'en': 'Password'},
    'name': {'ar': 'الاسم', 'en': 'Name'},
    'server': {'ar': 'عنوان السيرفر', 'en': 'Server address'},
    'welcomeBack': {'ar': 'أهلاً بيك تاني', 'en': 'Welcome back'},
    'noAccount': {'ar': 'معندكش حساب؟', 'en': 'No account yet?'},
    'haveAccount': {'ar': 'عندك حساب؟', 'en': 'Already have an account?'},
    'addBlock': {'ar': 'ضيف بلوك', 'en': 'Add block'},
    'addTask': {'ar': 'ضيف مهمة', 'en': 'Add task'},
    'newBlock': {'ar': 'بلوك جديد', 'en': 'New block'},
    'editBlock': {'ar': 'تعديل البلوك', 'en': 'Edit block'},
    'newTask': {'ar': 'مهمة جديدة', 'en': 'New task'},
    'title': {'ar': 'الاسم', 'en': 'Title'},
    'notes': {'ar': 'ملاحظات', 'en': 'Notes'},
    'from': {'ar': 'من', 'en': 'From'},
    'to': {'ar': 'لحد', 'en': 'To'},
    'date': {'ar': 'التاريخ', 'en': 'Date'},
    'category': {'ar': 'التصنيف', 'en': 'Category'},
    'noCategory': {'ar': 'بدون تصنيف', 'en': 'No category'},
    'reminder': {'ar': 'التذكير', 'en': 'Reminder'},
    'noReminder': {'ar': 'بدون تذكير', 'en': 'No reminder'},
    'onTime': {'ar': 'في نفس الموعد', 'en': 'Exactly on time'},
    'serverInvalid': {
      'ar': 'اكتب عنوان صحيح زي https://waqtak.wasmer.app',
      'en': 'Enter a valid address like https://waqtak.wasmer.app',
    },
    'repeat': {'ar': 'التكرار', 'en': 'Repeat'},
    'never': {'ar': 'أبداً', 'en': 'Never'},
    'daily': {'ar': 'كل يوم', 'en': 'Daily'},
    'weekly': {'ar': 'كل أسبوع', 'en': 'Weekly'},
    'days': {'ar': 'أي أيام؟', 'en': 'Which days?'},
    'priority': {'ar': 'الأولوية', 'en': 'Priority'},
    'low': {'ar': 'منخفضة', 'en': 'Low'},
    'normal': {'ar': 'عادية', 'en': 'Normal'},
    'high': {'ar': 'عالية', 'en': 'High'},
    'urgent': {'ar': 'عاجلة', 'en': 'Urgent'},
    'dueDate': {'ar': 'تاريخ الاستحقاق', 'en': 'Due date'},
    'dueTime': {'ar': 'وقت الاستحقاق', 'en': 'Due time'},
    'save': {'ar': 'احفظ', 'en': 'Save'},
    'cancel': {'ar': 'إلغاء', 'en': 'Cancel'},
    'delete': {'ar': 'امسح', 'en': 'Delete'},
    'now': {'ar': 'دلوقتي', 'en': 'Now'},
    'upNext': {'ar': 'اللي بعده', 'en': 'Up next'},
    'freeNow': {'ar': 'انت فاضي دلوقتي', 'en': 'You are free right now'},
    'nothingPlanned': {'ar': 'لسه مفيش حاجة مخططة', 'en': 'Nothing planned yet'},
    'nothingPlannedBody': {
      'ar': 'ابدأ ببلوك واحد: اختار بداية ونهاية، واديه اسم.',
      'en': 'Start with one block: pick a start and an end, and give it a name.',
    },
    'noTasksToday': {'ar': 'مفيش مهام مستحقة النهاردة', 'en': 'No tasks due today'},
    'tasksDueToday': {'ar': 'مهام مستحقة النهاردة', 'en': 'Tasks due today'},
    'doneTasks': {'ar': 'مهام خلصت', 'en': 'Done tasks'},
    'overdue': {'ar': 'متأخرة', 'en': 'Overdue'},
    'openTasks': {'ar': 'مهام مفتوحة', 'en': 'Open tasks'},
    'blocksToday': {'ar': 'بلوكات النهاردة', 'en': 'Blocks today'},
    'planned': {'ar': 'المخطط', 'en': 'Planned'},
    'minutes': {'ar': 'دقيقة', 'en': 'min'},
    'hours': {'ar': 'س', 'en': 'h'},
    'minBefore': {'ar': 'دقيقة قبل', 'en': 'min before'},
    'dayBefore': {'ar': 'قبلها بيوم', 'en': 'a day before'},
    'markDone': {'ar': 'تمّها', 'en': 'Mark done'},
    'reopen': {'ar': 'أرجّعها', 'en': 'Reopen'},
    'completionNote': {'ar': 'ملاحظة الإنجاز', 'en': 'Completion note'},
    'profile': {'ar': 'الملف الشخصي', 'en': 'Profile'},
    'timezone': {'ar': 'التوقيت', 'en': 'Timezone'},
    'language': {'ar': 'اللغة', 'en': 'Language'},
    'signOut': {'ar': 'تسجيل الخروج', 'en': 'Sign out'},
    'notifications': {'ar': 'الإشعارات', 'en': 'Notifications'},
    'notificationsBody': {
      'ar': 'التطبيق بيجدول تذكيرات الموبايل للـ48 ساعة الجاية، والسيرفر بيبعت الباقي.',
      'en': 'The app schedules local reminders for the next 48 hours; the server sends the rest.',
    },
    'enableNotifications': {'ar': 'فعّل الإشعارات', 'en': 'Enable notifications'},
    'offline': {'ar': 'مفيش نت — بتشوف آخر نسخة محفوظة', 'en': 'Offline — showing the last saved copy'},
    'retry': {'ar': 'جرب تاني', 'en': 'Retry'},
    'saved': {'ar': 'اتحفظ', 'en': 'Saved'},
    'deleted': {'ar': 'اتمسح', 'en': 'Deleted'},
    'thisOne': {'ar': 'البلوك ده بس', 'en': 'Only this one'},
    'wholeSeries': {'ar': 'السلسلة كلها', 'en': 'The whole series'},
    'repeatsQuestion': {'ar': 'البلوك ده متكرر، تعدّل ايه؟', 'en': 'This block repeats — what do you want to change?'},
    'all': {'ar': 'الكل', 'en': 'All'},
    'done': {'ar': 'خلصت', 'en': 'Done'},
    'open': {'ar': 'مفتوحة', 'en': 'Open'},
    'weekAtGlance': {'ar': 'الأسبوع في نظرة', 'en': 'Week at a glance'},
    'plannedTime': {'ar': 'وقت مخطط', 'en': 'Planned time'},
    'free': {'ar': 'فاضي', 'en': 'Free'},
    'loading': {'ar': 'لحظة…', 'en': 'Loading…'},
    'errorGeneric': {'ar': 'حصلت مشكلة، جرب تاني', 'en': 'Something went wrong, try again'},
    'wrongCredentials': {'ar': 'الإيميل أو كلمة السر غلط', 'en': 'Wrong email or password'},
  };

  String call(String key) {
    final entry = _values[key];
    if (entry == null) return key;
    return entry[locale] ?? entry['en'] ?? key;
  }

  /// Arabic weekday names, Sunday first.
  List<String> get weekdays => isArabic
      ? ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت']
      : ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

  List<String> get weekdaysShort => isArabic
      ? ['أحد', 'اثن', 'ثلا', 'أرب', 'خمي', 'جمع', 'سبت']
      : ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

  List<String> get months => isArabic
      ? ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر']
      : ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
}
