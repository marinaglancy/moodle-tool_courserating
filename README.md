[![MDL Shield](https://img.shields.io/endpoint?url=https%3A%2F%2Fmdlshield.com%2Fapi%2Fbadge%2Ftool_courserating)](https://mdlshield.com/plugins/tool_courserating)

# Course ratings

"Course ratings" plugin allows students to add ratings and reviews to the courses,
and teachers and other users to read them.

The custom course field that stores the average course rating is created automatically.
The course ratings will be displayed in any course listing that displays custom course
fields, for example, "All courses" page and site home.

The current course rating is also automatically added to each course home page.

Managers are able to permanently delete course reviews that were flagged by users.

By default every student enrolled into a course can leave a rating. It can be configured that only students who completed the course can do it.
There is also an option to allow to enable or disable course ratings for individual courses.

This plugin can be found in Moodle plugins directory:
https://moodle.org/plugins/tool_courserating
## Rendering the course widget at a custom location

Course formats and themes can render the native widget at their own location:

```php
$renderer = $PAGE->get_renderer('tool_courserating');
echo $renderer->course_rating_inline($course->id);
```

This returns the existing permission-checked widget without its client-side placement script.
A non-empty result claims the widget for the current page and course, so the automatic footer
callback does not output a second copy. A second inline call returns an empty string. Disabled
or inaccessible ratings return an empty string without claiming output. Rating forms, reviews
and their JavaScript listeners continue to use the plugin's existing implementation.

Pages that do not call this method retain the existing automatic placement and parent-selector
setting. The API does not change settings or stored ratings.
