<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Module tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE EXTENSION IF NOT EXISTS btree_gist');

        $this->addSql(<<<'SQL'
            CREATE TABLE identity_crew (
                id UUID PRIMARY KEY,
                name TEXT NOT NULL,
                work_start CHAR(5) NOT NULL,
                work_days TEXT NOT NULL
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE identity_person (
                id UUID PRIMARY KEY,
                name TEXT NOT NULL,
                role TEXT NOT NULL,
                crew_id UUID REFERENCES identity_crew (id),
                telegram_id BIGINT UNIQUE,
                active BOOLEAN NOT NULL,
                login TEXT UNIQUE,
                password_hash TEXT
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE identity_invitation (
                code_hash CHAR(64) PRIMARY KEY,
                person_id UUID NOT NULL REFERENCES identity_person (id),
                expires_at TIMESTAMP(0) NOT NULL,
                used_at TIMESTAMP(0)
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE sites_site (
                id UUID PRIMARY KEY,
                name TEXT NOT NULL,
                address TEXT NOT NULL,
                latitude DOUBLE PRECISION NOT NULL,
                longitude DOUBLE PRECISION NOT NULL,
                radius_m INT NOT NULL CHECK (radius_m > 0),
                active BOOLEAN NOT NULL
            )
            SQL);

        // No foreign keys between modules: each one owns only its own tables.
        $this->addSql(<<<'SQL'
            CREATE TABLE shifts_shift (
                id UUID PRIMARY KEY,
                person_id UUID NOT NULL,
                site_id UUID NOT NULL,
                started_at TIMESTAMP(0) NOT NULL,
                finished_at TIMESTAMP(0),
                start_mark JSONB NOT NULL,
                finish_mark JSONB,
                correction_reason TEXT,
                CHECK (finished_at > started_at),
                CHECK ((finished_at IS NULL) = (finish_mark IS NULL)),
                -- One open shift per person and no overlaps. An open shift lasts until infinity.
                CONSTRAINT shifts_no_overlap EXCLUDE USING gist (person_id WITH =, tsrange(started_at, finished_at) WITH &&)
            )
            SQL);
        $this->addSql('CREATE INDEX shifts_shift_started ON shifts_shift (started_at)');
        $this->addSql(<<<'SQL'
            CREATE TABLE shifts_photo (
                id UUID PRIMARY KEY,
                shift_id UUID NOT NULL REFERENCES shifts_shift (id),
                taken_at TIMESTAMP(0) NOT NULL
            )
            SQL);
        $this->addSql('CREATE INDEX shifts_photo_shift ON shifts_photo (shift_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE shifts_timesheet (
                person_id UUID NOT NULL,
                month CHAR(7) NOT NULL,
                status TEXT NOT NULL,
                note TEXT,
                PRIMARY KEY (person_id, month)
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE shifts_alert (
                kind TEXT NOT NULL,
                subject TEXT NOT NULL,
                raised_at TIMESTAMP(0) NOT NULL,
                PRIMARY KEY (kind, subject)
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE payroll_rate (
                person_id UUID NOT NULL,
                effective_from DATE NOT NULL,
                hourly_kopecks BIGINT NOT NULL CHECK (hourly_kopecks > 0),
                PRIMARY KEY (person_id, effective_from)
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE payroll_entry (
                id UUID PRIMARY KEY,
                person_id UUID NOT NULL,
                kind TEXT NOT NULL,
                amount_kopecks BIGINT NOT NULL,
                entry_date DATE NOT NULL,
                comment TEXT NOT NULL,
                reversal_of UUID UNIQUE REFERENCES payroll_entry (id)
            )
            SQL);
        $this->addSql('CREATE INDEX payroll_entry_person ON payroll_entry (person_id, entry_date)');

        $this->addSql(<<<'SQL'
            CREATE TABLE absences_request (
                id UUID PRIMARY KEY,
                person_id UUID NOT NULL,
                date_from DATE NOT NULL,
                date_to DATE NOT NULL,
                comment TEXT NOT NULL,
                status TEXT NOT NULL,
                decision_note TEXT
            )
            SQL);
        $this->addSql('CREATE INDEX absences_request_person ON absences_request (person_id, date_from)');

        $this->addSql(<<<'SQL'
            CREATE TABLE notifications_sent (
                event_key TEXT NOT NULL,
                chat_id BIGINT NOT NULL,
                sent_at TIMESTAMP(0) NOT NULL,
                PRIMARY KEY (event_key, chat_id)
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE audit_log (
                id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                happened_at TIMESTAMP(0) NOT NULL,
                actor_id UUID NOT NULL,
                action TEXT NOT NULL,
                summary TEXT NOT NULL
            )
            SQL);
        $this->addSql('CREATE TABLE app_setting (name TEXT PRIMARY KEY, value TEXT NOT NULL)');
    }

    public function down(Schema $schema): void
    {
        foreach ([
            'app_setting', 'audit_log', 'notifications_sent', 'absences_request', 'payroll_entry', 'payroll_rate', 'shifts_alert',
            'shifts_timesheet', 'shifts_photo', 'shifts_shift', 'sites_site', 'identity_invitation', 'identity_person', 'identity_crew',
        ] as $table) {
            $this->addSql("DROP TABLE $table");
        }
    }
}
