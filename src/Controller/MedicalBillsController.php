<?php

namespace Drupal\medical_bills\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller for Medical Bills summary and CSV download.
 */
class MedicalBillsController extends ControllerBase {

  /**
   * Summary page after form submission.
   */
  public function summary() {
    $session = \Drupal::request()->getSession();
    $data = $session->get('medical_bills_data');

    if (empty($data)) {
      return [
        '#markup' => '<p class="mb-no-data">' . $this->t('No data found. Please <a href="/medical-bills">fill out the form</a> first.') . '</p>',
      ];
    }

    $patient = $data['patient'] ?? [];
    $visits = $data['visits_wrapper']['visits'] ?? [];

    // Calculate totals.
    $total_billed = 0;
    $total_covered = 0;
    $total_owed = 0;

    foreach ($visits as $visit) {
      $charges = $visit['charges_wrapper']['charges'] ?? [];
      foreach ($charges as $charge) {
        $total_billed += (float) ($charge['amount_billed'] ?? 0);
        $total_covered += (float) ($charge['amount_covered'] ?? 0);
        $total_owed += (float) ($charge['amount_owed'] ?? 0);
      }
    }

    return [
      '#theme' => 'medical_bills_summary',
      '#patient' => $patient,
      '#visits' => $visits,
      '#total_billed' => number_format($total_billed, 2),
      '#total_covered' => number_format($total_covered, 2),
      '#total_owed' => number_format($total_owed, 2),
      '#attached' => ['library' => ['medical_bills/medical_bills']],
    ];
  }

  /**
   * Download CSV of submitted data.
   */
  public function downloadCsv() {
    $session = \Drupal::request()->getSession();
    $data = $session->get('medical_bills_data');

    if (empty($data)) {
      return new Response('No data available.', 404);
    }

    $patient = $data['patient'] ?? [];
    $visits = $data['visits_wrapper']['visits'] ?? [];

    $response = new StreamedResponse(function () use ($patient, $visits) {
      $handle = fopen('php://output', 'w');

      // Patient info header.
      fputcsv($handle, ['PATIENT INFORMATION']);
      fputcsv($handle, ['Full Name', $patient['full_name'] ?? '']);
      fputcsv($handle, ['Date of Birth', $patient['dob'] ?? '']);
      fputcsv($handle, ['Phone', $patient['phone'] ?? '']);
      fputcsv($handle, ['Insurance Provider', $patient['insurance_provider'] ?? '']);
      fputcsv($handle, ['Insurance ID', $patient['insurance_id'] ?? '']);
      fputcsv($handle, []);

      // Visits and charges.
      fputcsv($handle, ['VISITS & CHARGES']);
      fputcsv($handle, [
        'Visit #',
        'Visit Date',
        'Doctor / Facility',
        'Diagnosis',
        'Charge #',
        'Service',
        'Amount Billed',
        'Amount Covered',
        'Amount Owed',
        'Date Paid',
        'Payment Status',
      ]);

      $total_billed = 0;
      $total_covered = 0;
      $total_owed = 0;

      foreach ($visits as $v_idx => $visit) {
        $charges = $visit['charges_wrapper']['charges'] ?? [];
        foreach ($charges as $c_idx => $charge) {
          $billed = (float) ($charge['amount_billed'] ?? 0);
          $covered = (float) ($charge['amount_covered'] ?? 0);
          $owed = (float) ($charge['amount_owed'] ?? 0);
          $total_billed += $billed;
          $total_covered += $covered;
          $total_owed += $owed;

          fputcsv($handle, [
            $v_idx + 1,
            $visit['visit_date'] ?? '',
            $visit['doctor'] ?? '',
            $visit['diagnosis'] ?? '',
            $c_idx + 1,
            $charge['service'] ?? '',
            '$' . number_format($billed, 2),
            '$' . number_format($covered, 2),
            '$' . number_format($owed, 2),
            $charge['date_paid'] ?? '',
            $charge['payment_status'] ?? '',
          ]);
        }
      }

      // Totals row.
      fputcsv($handle, []);
      fputcsv($handle, ['', '', '', '', '', 'TOTALS', '$' . number_format($total_billed, 2), '$' . number_format($total_covered, 2), '$' . number_format($total_owed, 2), '', '']);

      fclose($handle);
    });

    $filename = 'medical-bills-' . ($patient['full_name'] ? preg_replace('/[^a-z0-9]/i', '-', strtolower($patient['full_name'])) : 'summary') . '-' . date('Y-m-d') . '.csv';

    $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
    $response->headers->set('Pragma', 'no-cache');
    $response->headers->set('Expires', '0');

    return $response;
  }

}
