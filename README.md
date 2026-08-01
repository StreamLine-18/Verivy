# Management Information System (SIM) - Document Application

A web-based information system to manage the application process for feasibility documents by companies or applicants. This system is designed with a focus on modern UI/UX, high performance, and clean architecture.

## 🚀 Key Features
- **Authentication & Authorization:** Utilizes Laravel Sanctum with Role-Based Access Control (RBAC) implementation (Pemohon & Penilai).
- **Interactive Dashboard:** Data visualization using Chart.js with backend query caching.
- **Project Management:** Create, edit, submit, and delete project applications.
- **Document Management:** Upload PDF documents with validation for format and 10MB maximum size.
- **Approval Workflow:** Reviewers (Penilai) can approve, reject, or request revisions on applications.
- **Data Export:** Export project data to CSV format.
- **Database Performance:** Optimized with PostgreSQL, B-Tree indexing on critical columns (status, year, user_id, project_id), and pagination.

## 💻 Tech Stack
- **Backend:** PHP 8.2+, Laravel 12
- **Frontend:** Vue.js 3 (Composition API), Inertia.js, Tailwind CSS
- **Database:** PostgreSQL
- **Development Environment:** Laravel Sail (Docker)

## 🛠️ Installation & Setup

Ensure your system has **Docker** and **Docker Compose** installed.

1. **Clone Repository**
   ```bash
   git clone git@gitlab.com:StreamLine-18/technical-test.git
   cd SIM
   ```

2. **Copy Environment Variables**
   ```bash
   cp .env.example .env
   ```
   *Note: Make sure `DB_CONNECTION=pgsql` is set in your `.env`.*

3. **Install Composer Dependencies via Sail Container**
   ```bash
   docker run --rm \
       -u "$(id -u):$(id -g)" \
       -v "$(pwd):/var/www/html" \
       -w /var/www/html \
       laravelsail/php82-composer:latest \
       composer install --ignore-platform-reqs
   ```

4. **Start Docker Sail**
   ```bash
   ./vendor/bin/sail up -d
   ```

5. **Generate Application Key & Link Storage**
   ```bash
   ./vendor/bin/sail artisan key:generate
   ./vendor/bin/sail artisan storage:link
   ```

6. **Run Migrations & Database Seeders**
   ```bash
   ./vendor/bin/sail artisan migrate:fresh --seed
   ```
   *The default seeder will generate 1 Pemohon account, 1 Penilai account, and 50 sample projects.*

7. **Install & Compile Frontend Assets**
   ```bash
   ./vendor/bin/sail npm install
   ./vendor/bin/sail npm run build
   ```
   *Use `npm run dev` if you want to run the Vite development server.*

8. **Access the Application**
   Open your browser and navigate to: `http://localhost`

## 🧪 Stress Testing Performance
To prove that this system can handle tens of thousands of records without performance degradation (as per the requirement of 10,000 projects, 1,000 Pemohon, 1,000 Penilai), you can run the dedicated Stress Test Seeder:

```bash
./vendor/bin/sail artisan db:seed --class=StressTestSeeder
```
*Note: This process may take a few minutes as it generates and batch-inserts tens of thousands of records into PostgreSQL.*

## 🔐 Test Credentials (Default Seeder)

**Applicant (Pemohon) Account:**
- **Email:** pemohon@test.com
- **Password:** password

**Reviewer (Penilai) Account:**
- **Email:** penilai@test.com
- **Password:** password

## 📂 Project Structure & Clean Code
This project adopts PSR-12 coding standards and modular Vue component structuring.
