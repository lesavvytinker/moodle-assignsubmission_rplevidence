# RPL evidence (assignsubmission_rplevidence)

Assignment submission plugin for RPL portfolios. It works like a file submission, and learners can also **reuse files they have already submitted in sibling RPL courses** without uploading them again.

## How reuse works
- When editing their submission, the learner sees "Reuse evidence you have already submitted". This lists their own files from their latest submission in every other assignment that uses this plugin, within the site's reuse scope.
- Ticked files are **copied** into this submission. Moodle stores the file content once, so a copy takes no extra disk space. The evidence stays with this course even if the other course is deleted or the learner is unenrolled from it.
- The source course and assignment are recorded and shown to the assessor under "Evidence reused from other courses".
- Only the learner sees reuse options. A teacher editing on the learner's behalf does not, and team submissions don't support reuse.
- Accepted file types and maximum size for this assignment are respected. The file limit counts uploads and reused files together.

## Learner evidence mapping
The learner shows which criteria (the competencies linked to the assignment) each piece of evidence covers, the way a paper RPL mapping grid works.
- After uploading and saving, the learner clicks **Map your evidence** on the submission page.
- **Per uploaded file** (default): each file is a tile. The learner picks the criteria it shows and can add a note such as "pages 3 to 5".
- **Per criterion**: one tile per criterion, grouped by element. The learner picks the files that show it.
- The page lists any criteria with nothing claimed yet.
- The assessor sees the claims in the submission view, as a table grouped by element. If PC matrix is installed, each tile also shows "Learner claims: …" and its evidence picker is prefilled from the claim. The result still starts at **Not assessed**.
- **Required** blocks "Submit for grading" until every criterion has at least one file claimed. This only applies when the assignment asks learners to click Submit; otherwise there's no submit step to check.
- Claims are stored per file name. Removing a file removes its claims, and notes are kept if the teacher later switches layout.

## Where the wording comes from
The mapping page (tiles, the criteria list for each file, and the list of criteria not claimed yet) and the assessor's table of claims show each competency's **description**, not its title (Moodle's *Short name*), because long titles are often cut off with "…". When you build a framework, put the full wording in the description, and keep the title the same apart from being cut off if it's too long.
- If the description leaves out the number at the start of the title ("1.2", "PE1"), it's added.
- With no description, the title is shown. Units (the top level) keep their title unless it's cut off.
- Sub-points: a sub-point's description can give its parent's wording in brackets at the end, such as "KE3.1: mental health (issues affecting client groups, including)". It's left out under the parent's heading, and shown on its own line where there's no heading.
- With the per criterion layout, a description with lists or several paragraphs keeps its layout, under the title.

## Settings
- Site (Plugins > Activity modules > Assignment > Submission plugins > RPL evidence): the reuse scope (parent category, the default, which covers every intake subcategory of a qualification; same category only; same top-level category; or the whole site), maximum files, accepted types and maximum size.
- Per assignment: maximum files, maximum size, accepted types, "Let learners reuse evidence from sibling courses", learner evidence mapping (Off, Optional or Required before submitting), and mapping layout (per uploaded file or per criterion).

Pairs with **PC matrix** (assignfeedback_pcmatrix), which lists these files in its per-PC evidence picker.

## Install
Unzip to `mod/assign/submission/rplevidence` (in Moodle 5.1: `public/mod/assign/submission/rplevidence`) and visit Site administration > Notifications.

Requires Moodle 5.1. Alpha: not yet tested on a live site.
