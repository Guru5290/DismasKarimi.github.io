# Dismas Karimi · Engineering portfolio

[Open portfolio](https://guru5290.github.io/DismasKarimi.github.io/) · [Deployments](https://github.com/Guru5290/DismasKarimi.github.io/actions)

## Add photos, videos and documentation

Choose a project, drag files into the GitHub upload window, and commit to gh-pages. Only repository editors can publish. All published files are public.

- [Robotic metal printing](https://github.com/Guru5290/DismasKarimi.github.io/upload/gh-pages/uploads/waam)
- [Autonomous mobile robot](https://github.com/Guru5290/DismasKarimi.github.io/upload/gh-pages/uploads/amr)
- [Chess robotic arm](https://github.com/Guru5290/DismasKarimi.github.io/upload/gh-pages/uploads/chess)

Uploads appear after the original images. Name additions like 05-Torch-test.mp4 or Project-report.pdf. Images and clips are sorted by file name. Use JPG, PNG, WebP, AVIF, GIF, MP4 (H.264 recommended), M4V or WebM. Documents (PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, TXT, MD, ZIP) appear as links. For large clips use a hosted demo link in src/work.js. Replace public/resume.pdf when you have a new résumé.

## Edit

Project text and links live in src/work.js. The landing page and notes list are in src/pages/index.astro. Write a GitHub issue with photos or clips, then add the title and matching issue number to the notes section. The first two threads use issues 1 and 2.

## Build

Use Node 24, npm ci, npm run dev. Run npm run build and npm run preview for a production check. Astro generates dist/ with the repository base path. The read-only workflow checks builds on main. For design or text changes, copy dist (including _astro and _config.yml) into the gh-pages branch, preserving uploads. Commit and push that branch. GitHub Pages generates uploads.json using Jekyll. Do not add .nojekyll. Ordinary media uploads only need the links above.
