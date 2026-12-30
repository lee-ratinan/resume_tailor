# Resume Tailor

A CodeIgniter 4 app (in `appstarter/`) that keeps your career facts in one place and fits a resume to each job posting.

- Portal: <http://localhost:8205>, container `resume_tailor`
- Database: MySQL on host port 8206, container `resume_tailor_mysql`

Both containers are defined in `../docker-compose.yml`, which also passes the database login to the app.

## Set-up

```bash
cd appstarter
composer install
cp env .env        # then set GEMINI_API_KEY, ANTHROPIC_API_KEY or both
docker exec -w /var/www/html/appstarter resume_tailor php spark migrate
```

## The two modes

1. **Master data** (`/master`): personal details, work, education, skills, languages, projects, certifications.
2. **Tailor a resume** (`/jobs`): the link, title, job ID and company of a posting. The description is read from the link, or pasted when the site blocks that. Each tailoring is kept as a version, and printing it gives the PDF.

## How facts stay facts

The AI writes the headline, summary and bullet points, and picks entries by id. Employers, titles, dates, degrees and skill names are copied from the database (`ResumeTailor::assemble`). The wording of the bullets is still AI-written, so read a resume before sending it.

Name, email, phone and links are never sent to the API. The rest of the master data, salary expectation included, is. Salary is used only for the "Check before applying" notes.

## AI models

The user picks a model for each run (`app/Libraries/AiModels.php`): Gemini 4 Hydrogen, Gemini Helium or Gemini 3.8 Flash on Google's free tier, or Claude Opus 5.6. A provider without a key in `.env` is shown but cannot be picked.

- On the free tier, Google may use what is sent to improve its products.
- Gemini uses implicit context caching, the only kind its Interactions API has. It starts at 4,096 input tokens and is not guaranteed. The prompt is ordered instructions, master data, job, so that a second job soon after the first can reuse the start. Each resume shows how many tokens came from the cache.

Users can also pick no model: "Get the prompt" on the job page gives the whole request as text to paste into any AI chat. It needs no key, leaves out name and contact details, and its result is neither checked nor saved here.

## Code map

- `app/Libraries/MasterSections.php`: every master data field; drives forms, validation and tables
- `app/Libraries/ResumeTailor.php`: the prompt, the check of the AI's answer and the assembly
- `app/Libraries/GeminiWriter.php`, `ClaudeWriter.php`: one class per AI provider
- `app/Libraries/JobPostingReader.php`: downloads a posting; refuses private network addresses
- `app/Controllers/Profile.php`, `public/js/picture.js`: picture crop to 600x600 WebP

## Tests

```bash
docker exec -w /var/www/html/appstarter resume_tailor vendor/bin/phpunit --no-coverage
```

They use an in-memory SQLite database and never call the API.
