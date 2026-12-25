# Resume Tailor

A CodeIgniter 4 app (in `appstarter/`) that keeps your career facts in one place and fits a resume to each job posting.

- Portal: <http://localhost:8205>, container `resume_tailor`
- Database: MySQL on host port 8206, container `resume_tailor_mysql`

Both containers are defined in `../docker-compose.yml`, which also passes the database login to the app.

## Set-up

```bash
cd appstarter
composer install
cp env .env        # then set ANTHROPIC_API_KEY (from https://platform.claude.com)
docker exec -w /var/www/html/appstarter resume_tailor php spark migrate
```

## The two modes

1. **Master data** (`/master`): personal details, work, education, skills, languages, projects, certifications.
2. **Tailor a resume** (`/jobs`): the link, title, job ID and company of a posting. The description is read from the link, or pasted when the site blocks that. Each tailoring is kept as a version, and printing it gives the PDF.

## How facts stay facts

Claude (`claude-opus-5-6`) writes the headline, summary and bullet points, and picks entries by id. Employers, titles, dates, degrees and skill names are copied from the database (`ResumeTailor::assemble`). The wording of the bullets is still AI-written, so read a resume before sending it.

Name, email, phone and links are never sent to the API. The rest of the master data, salary expectation included, is. Salary is used only for the "Check before applying" notes.

## Code map

- `app/Libraries/MasterSections.php`: every master data field; drives forms, validation and tables
- `app/Libraries/ResumeTailor.php`: the prompt, the Claude request and the assembly
- `app/Libraries/JobPostingReader.php`: downloads a posting; refuses private network addresses
- `app/Controllers/Profile.php`, `public/js/picture.js`: picture crop to 600x600 WebP

## Tests

```bash
docker exec -w /var/www/html/appstarter resume_tailor vendor/bin/phpunit --no-coverage
```

They use an in-memory SQLite database and never call the API.
