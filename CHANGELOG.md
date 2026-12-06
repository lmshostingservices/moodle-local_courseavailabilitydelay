## [1.1.0] - 2026-12-06

### Fixed
- **Delays did nothing.** The plugin filtered courses from a Moodle callback that does not exist
  (`pre_course_get_enrolled_courses_by_timeline_classification`), so delayed courses showed and
  opened straight away on every Moodle version.

### Changed
- A learner who opens a course before it opens for them is sent to My courses with
  "This course opens for you on <date>". Web service and AJAX requests are refused the same way.
- Course overview lists a delayed course under **Future**, dated the day it opens.
- Site administrators, plugin managers and course staff (editing and non-editing teachers) are
  never delayed.
- Database tables renamed to start with the plugin name (Moodle's plugin checks require it).
  Existing rules and overrides move across on upgrade.
- Now needs Moodle 4.3 or later (longer table names). Supports 4.3 to 5.3. Added PHPUnit tests.

## [v1.0.10] - 2026-11-02

### Fixed
- Run unlock verification only when this plugin's own settings page is opened.

## [v1.0.9] - 2026-08-29

### Changed
- RELEASE RECOVERY: Republished the reviewed authoritative source under a new immutable tag because the historical tag contained a different source tree. No functional changes.

# Changelog - local_courseavailabilitydelay

