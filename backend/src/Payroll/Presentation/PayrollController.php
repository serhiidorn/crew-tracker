<?php

declare(strict_types=1);

namespace App\Payroll\Presentation;

use App\Identity\Contract\AuthenticatedPerson;
use App\Payroll\Application\ManagePay;
use App\Payroll\Application\PayrollReport;
use App\Payroll\Application\SpreadsheetWriter;
use App\Payroll\Application\StatementBuilder;
use App\Shared\Domain\Month;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class PayrollController
{
    #[Route('/api/app/balance', methods: ['GET'])]
    public function own(#[CurrentUser] AuthenticatedPerson $person, Request $request, StatementBuilder $statements): JsonResponse
    {
        return new JsonResponse($statements->forPerson($person->personId(), Month::fromString($request->query->getString('month'))));
    }

    #[Route('/api/admin/payroll/{month}', requirements: ['month' => '20\d\d-\d\d'], methods: ['GET'])]
    #[IsGranted('ROLE_OWNER')]
    public function month(string $month, PayrollReport $report): JsonResponse
    {
        return new JsonResponse(['rows' => $report->month(Month::fromString($month))]);
    }

    #[Route('/api/admin/payroll/{month}/export', requirements: ['month' => '20\d\d-\d\d'], methods: ['GET'])]
    #[IsGranted('ROLE_OWNER')]
    public function export(string $month, PayrollReport $report, SpreadsheetWriter $writer): BinaryFileResponse
    {
        $period = Month::fromString($month);
        $response = new BinaryFileResponse($writer->write($period, $report->month($period)), headers: [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
        $response->setContentDisposition('attachment', "zarplata-$period.xlsx");

        return $response->deleteFileAfterSend();
    }

    #[Route('/api/admin/payroll/entries/{id}', requirements: ['id' => Requirement::UUID], methods: ['PUT'])]
    #[IsGranted('ROLE_OWNER')]
    public function issue(string $id, #[CurrentUser] AuthenticatedPerson $actor, #[MapRequestPayload] EntryRequest $body, ManagePay $pay): Response
    {
        $pay->issue($actor->personId(), strtolower($id), $body->personId, $body->kind, $body->amount, $body->date, $body->comment);

        return new Response(status: 204);
    }

    #[Route('/api/admin/payroll/entries/{id}/reverse', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[IsGranted('ROLE_OWNER')]
    public function reverse(string $id, #[CurrentUser] AuthenticatedPerson $actor, #[MapRequestPayload] ReversalRequest $body, ManagePay $pay): Response
    {
        $pay->reverse($actor->personId(), strtolower($body->id), strtolower($id), $body->reason);

        return new Response(status: 204);
    }

    #[Route('/api/admin/payroll/rates/{personId}', requirements: ['personId' => Requirement::UUID], methods: ['PUT'])]
    #[IsGranted('ROLE_OWNER')]
    public function rate(string $personId, #[CurrentUser] AuthenticatedPerson $actor, #[MapRequestPayload] RateRequest $body, ManagePay $pay): Response
    {
        $pay->setRate($actor->personId(), strtolower($personId), $body->effectiveFrom, $body->hourly);

        return new Response(status: 204);
    }
}
