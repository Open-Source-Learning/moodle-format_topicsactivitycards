# Topics activity cards format for Moodle

A course format that shows a course's sections and activities as cards, with images, descriptions, durations and
tags. Learners see an attractive, visual course page, and teachers control each card's layout without any custom
code.

**[Read the documentation](https://open-source-learning.github.io/moodle-format_topicsactivitycards/)** for a full
walkthrough with screenshots.

## Requirements

- Moodle 4.5.

## Installation

- Install the plugin from *Site administration > Plugins > Install plugins*, or unzip it into
  `course/format/topicsactivitycards`.
- Log in as an administrator and complete the upgrade.

## Getting started

- In a course's settings, set *Format* to *Topics activity cards format*, and choose the default layouts for its
  sections and activities.
- In each section's settings, choose its layout and width, and give it a card image or video, tags and extra CSS
  classes.
- In each activity's settings, give its card an image or icon, a duration, tags, a footer, a width, and an optional
  description to show in place of the activity's own.
- Learners can filter the course by tag, and SCORM packages can be shown full-screen.

See the [documentation](https://open-source-learning.github.io/moodle-format_topicsactivitycards/) for details of
every setting.

## Recompiling the CSS

```
sass scss/styles.scss styles.css
```

## Support

Please report bugs and suggest improvements in the
[issue tracker](https://github.com/Open-Source-Learning/moodle-format_topicsactivitycards/issues).

If the plugin is useful to you, please consider
[making a donation](https://buy.stripe.com/dRmdR96Vi10a5qt2yV2VG02) to support its development.

## Author

The plugin has been written and is currently maintained by
[Andrew Hancox](https://www.linkedin.com/in/andrewdchancox/) on behalf of
[Open Source Learning](https://opensourcelearning.co.uk).

## Licence

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public
License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later
version. See [LICENSE.md](LICENSE.md).
