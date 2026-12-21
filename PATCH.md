# Waqtak patch — login without the server field, editable server address, reminder lead, app timezone

Patched against `MoAlshaka/waqtak` at `012d006` (the commit with the wasmer.app default URL
and the custom app icon). Nothing in this patch touches the default API URL or the icon.

## What changed

1. **Login no longer asks for a server address.** The field is gone from the login form; the
   app uses the saved address, or the compiled default on a first run. Registration still
   shows the field (that is where you set up a server), and Settings still owns it afterwards.
2. **Settings: the server row is editable.** It is a text field with a Save button and inline
   validation: `http` or `https` + a host, trailing slashes and stray spaces are trimmed, and
   nothing is saved when the value cannot build a URL. The saved address survives a restart
   (covered by a test). The 48-hour notification note and the logout button are unchanged.
3. **Reminder lead: `0` now means "exactly on time".** It used to mean "no reminder" on both
   the server and the phone, which made "remind me at the item's time" impossible. New
   contract, on both sides: `-1` = no reminder, `0` = at the item's own time, `n > 0` =
   n minutes before. Both editors and the web forms offer all three, and a block card shows
   the lead so it is visible, not hidden.
4. **App timezone is `Africa/Cairo`** (`config/app.php`), with storage still in UTC. To make
   that safe, every instant column is read and written through a new `App\Casts\UtcInstant`
   cast, and every query binding or comparison uses an explicit UTC clock
   (`CarbonImmutable::now('UTC')`). Without that, Eloquent would read a stored UTC value as
   Cairo wall clock and every reminder would be two hours early. `WallClock` is still the
   only place that converts wall-clock time.

## Files changed (32)

```
API.md
app/Http/Controllers/Api/ReminderController.php
app/Http/Controllers/Api/ScheduleController.php
app/Http/Controllers/Api/TaskController.php
app/Http/Controllers/Web/DashboardController.php
app/Http/Controllers/Web/TaskBoardController.php
app/Http/Requests/StoreBlockRequest.php
app/Http/Requests/StoreTaskRequest.php
app/Http/Requests/UpdateBlockRequest.php
app/Http/Requests/UpdateTaskRequest.php
app/Http/Resources/BlockResource.php
app/Http/Resources/TaskResource.php
app/Models/DeviceToken.php
app/Models/Reminder.php
app/Models/Task.php
app/Models/TimeBlock.php
app/Models/User.php
app/Services/ReminderService.php
app/Services/ScheduleService.php
config/app.php
lang/ar.json
mobile_app/lib/editors.dart
mobile_app/lib/notifications.dart
mobile_app/lib/screens.dart
mobile_app/lib/screens2.dart
mobile_app/lib/store.dart
mobile_app/lib/strings.dart
mobile_app/lib/ui/common.dart
resources/views/components/block-card.blade.php
resources/views/partials/block-form.blade.php
resources/views/partials/task-form.blade.php
tests/Feature/Api/TaskAndReminderTest.php
```

## Files added (3)

```
app/Casts/UtcInstant.php              (new: UTC read/write boundary for every instant column)
mobile_app/test/store_test.dart       (new: saved server address survives a restart, bad values refused)
tests/Feature/TimezoneTest.php        (new: app timezone Cairo + UTC storage + dispatcher timing)
```

## Files deleted

None.

## How to apply

The patch folder mirrors the repository, so copying it over the repo root replaces exactly the
files above and adds the three new ones. Nothing else is touched.

**CMD** (adjust the two paths):

```cmd
robocopy "C:\Users\YOU\Downloads\waqtak-patch" "C:\path\to\waqtak" /E /NFL /NDL /NJH /NJS
```

`robocopy` prints an exit code of 1 when it copied files successfully — that is not an error.

**PowerShell** (adjust the two paths):

```powershell
Copy-Item -Path "C:\Users\YOU\Downloads\waqtak-patch\*" -Destination "C:\path\to\waqtak" -Recurse -Force
```

If you would rather copy single files:

```cmd
copy /Y "C:\Users\YOU\Downloads\waqtak-patch\config\app.php" "C:\path\to\waqtak\config\app.php"
```

## Database

**No migration is needed.** No schema changed: `reminders.type`, the lead column and every
table stay as they are. Plain `php artisan migrate` is enough (it will be a no-op).

Because you said you are re-running from scratch anyway, `php artisan migrate:fresh --seed`
is the clean route, and it also fixes two seeded tasks that had a lead of `0` (they now fire
at their own time instead of never). If you keep old data instead, the only visible effect is
that rows with a lead of `0` start sending a reminder at the item's time.

## Verify after copying

```cmd
php artisan test
```

```cmd
cd mobile_app
flutter analyze
flutter test
```

Expected: `43 passed (164 assertions)` on the server (it was 38 before this patch) and
`All tests passed!` on the app with no analyzer errors.

## Notes for you

- `php artisan config:clear` once after copying, in case a cached config from the old
  timezone is still around.
- If you deploy with the Dockerfile, nothing changes there; the app timezone now comes from
  `config/app.php` rather than the environment.
- The server still stores UTC and shows Cairo. Changing a user's timezone in Settings still
  changes what they see; the app timezone only sets the default the server falls back to.
