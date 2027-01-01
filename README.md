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

## Position of the rating on the course page

By default the course rating is added to the page header (`#page-header`).

Themes and course formats can display it in a different place, without any site configuration, by adding
an empty placeholder to the course page:

```html
<div data-region="tool_courserating-slot"></div>
```

Site administrators can use the setting "CSS selector for parent element" to specify another parent element,
or a comma-separated list of selectors. This setting has priority over the placeholder.

The course rating is added to the first element found on the page, in this order:
1. Selectors from the setting "CSS selector for parent element"
2. The placeholder `[data-region=tool_courserating-slot]`
3. The page header `#page-header`

## Download

This plugin can be found in Moodle plugins directory:
https://moodle.org/plugins/tool_courserating