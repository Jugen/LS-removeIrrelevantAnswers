# removeIrrelevantAnswers

When using relevance in multiple choice questions, you may want to remove the irrelevant items instead of hiding or disabling them.

This version is for LimeSurvey 7.16 and later 7.X. For LimeSurvey 6.X use version 1.0.0.

## Do I still need it?

LimeSurvey 7.16 itself already leaves out irrelevant rows of _Multiple choice_ and array questions, when their relevance can't change on the current page.
This plugin adds the same for:

- _Multiple choice with comments_
- _Multiple short text_
- _Multiple choice_ with the array filter style set to Disabled

Rows whose relevance depends on an answer on the same page stay hidden instead of being removed, so that they can still appear when that answer changes. This includes all rows that depend on another question when the survey is shown all in one page.
Rows also stay hidden when `emcache_cache_qanda` is on, and for _Multiple choice with comments_ when `deletenonvalues` is off.

## Documentation

Before activate this plugin you need to get and activate version 0.4.0 or later of the [toolsDomDocument plugin](https://gitlab.com/SondagesPro/coreAndTools/toolsDomDocument).

Settings:
_New question attribute_: Remove Irrelevant Answers, under Logic to switch on or off.

## Copyright
- Copyright © 2024 Jurgen Doll
- Licence : GNU General Public License <https://www.gnu.org/licenses/gpl-3.0.html>
