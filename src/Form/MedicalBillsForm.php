<?php

namespace Drupal\medical_bills\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;

/**
 * Public-facing Medical Bills Tracker form.
 */
class MedicalBillsForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'medical_bills_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#attached']['library'][] = 'medical_bills/medical_bills';
    $form['#tree'] = TRUE;

    // ── PATIENT INFO ──────────────────────────────────────────────────────────
    $form['patient'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Patient Information'),
      '#attributes' => ['class' => ['mb-patient-section']],
    ];

    $form['patient']['full_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Full Name'),
      '#required' => TRUE,
      '#attributes' => ['placeholder' => 'e.g. John Doe'],
    ];

    $form['patient']['dob'] = [
      '#type' => 'date',
      '#title' => $this->t('Date of Birth'),
      '#required' => TRUE,
    ];

    $form['patient']['phone'] = [
      '#type' => 'tel',
      '#title' => $this->t('Phone Number'),
      '#attributes' => ['placeholder' => 'e.g. (555) 123-4567'],
    ];

    $form['patient']['insurance_provider'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Insurance Provider'),
      '#attributes' => ['placeholder' => 'e.g. BlueCross BlueShield'],
    ];

    $form['patient']['insurance_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Insurance ID / Member Number'),
      '#attributes' => ['placeholder' => 'e.g. XYZ123456789'],
    ];

    // ── VISITS ────────────────────────────────────────────────────────────────
    $visit_count = $form_state->get('visit_count');
    if ($visit_count === NULL) {
      $visit_count = 1;
      $form_state->set('visit_count', $visit_count);
    }

    $form['visits_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'visits-wrapper', 'class' => ['mb-visits-wrapper']],
    ];

    $form['visits_wrapper']['visits_title'] = [
      '#markup' => '<h3 class="mb-section-title">' . $this->t('Medical Visits') . '</h3>',
    ];

    for ($v = 0; $v < $visit_count; $v++) {
      $charge_count_key = 'charge_count_' . $v;
      $charge_count = $form_state->get($charge_count_key);
      if ($charge_count === NULL) {
        $charge_count = 1;
        $form_state->set($charge_count_key, $charge_count);
      }

      $form['visits_wrapper']['visits'][$v] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Visit @num', ['@num' => $v + 1]),
        '#attributes' => ['class' => ['mb-visit-fieldset']],
      ];

      $form['visits_wrapper']['visits'][$v]['visit_date'] = [
        '#type' => 'date',
        '#title' => $this->t('Date of Visit'),
        '#required' => TRUE,
      ];

      $form['visits_wrapper']['visits'][$v]['doctor'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Doctor / Facility'),
        '#required' => TRUE,
        '#attributes' => ['placeholder' => 'e.g. Dr. Smith / City Hospital'],
      ];

      $form['visits_wrapper']['visits'][$v]['diagnosis'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Diagnosis / Reason for Visit'),
        '#attributes' => ['placeholder' => 'e.g. Annual checkup, Flu, Broken arm'],
      ];

      // ── CHARGES per visit ──────────────────────────────────────────────────
      $form['visits_wrapper']['visits'][$v]['charges_wrapper'] = [
        '#type' => 'container',
        '#attributes' => [
          'id' => 'charges-wrapper-' . $v,
          'class' => ['mb-charges-wrapper'],
        ],
      ];

      $form['visits_wrapper']['visits'][$v]['charges_wrapper']['charges_title'] = [
        '#markup' => '<h4 class="mb-charges-title">' . $this->t('Charges for this Visit') . '</h4>',
      ];

      for ($c = 0; $c < $charge_count; $c++) {
        $form['visits_wrapper']['visits'][$v]['charges_wrapper']['charges'][$c] = [
          '#type' => 'fieldset',
          '#title' => $this->t('Charge @num', ['@num' => $c + 1]),
          '#attributes' => ['class' => ['mb-charge-fieldset']],
        ];

        $form['visits_wrapper']['visits'][$v]['charges_wrapper']['charges'][$c]['service'] = [
          '#type' => 'textfield',
          '#title' => $this->t('Service / Procedure'),
          '#required' => TRUE,
          '#attributes' => ['placeholder' => 'e.g. X-Ray, Blood test, Consultation'],
        ];

        $form['visits_wrapper']['visits'][$v]['charges_wrapper']['charges'][$c]['amount_billed'] = [
          '#type' => 'number',
          '#title' => $this->t('Amount Billed ($)'),
          '#step' => '0.01',
          '#min' => '0',
          '#attributes' => ['placeholder' => '0.00'],
        ];

        $form['visits_wrapper']['visits'][$v]['charges_wrapper']['charges'][$c]['amount_covered'] = [
          '#type' => 'number',
          '#title' => $this->t('Amount Covered by Insurance ($)'),
          '#step' => '0.01',
          '#min' => '0',
          '#attributes' => ['placeholder' => '0.00'],
        ];

        $form['visits_wrapper']['visits'][$v]['charges_wrapper']['charges'][$c]['amount_owed'] = [
          '#type' => 'number',
          '#title' => $this->t('Amount You Owe ($)'),
          '#step' => '0.01',
          '#min' => '0',
          '#attributes' => ['placeholder' => '0.00'],
        ];

        $form['visits_wrapper']['visits'][$v]['charges_wrapper']['charges'][$c]['date_paid'] = [
          '#type' => 'date',
          '#title' => $this->t('Date Paid (if paid)'),
        ];

        $form['visits_wrapper']['visits'][$v]['charges_wrapper']['charges'][$c]['payment_status'] = [
          '#type' => 'select',
          '#title' => $this->t('Payment Status'),
          '#options' => [
            'unpaid' => $this->t('Unpaid'),
            'paid' => $this->t('Paid'),
            'pending' => $this->t('Pending Insurance'),
            'disputed' => $this->t('Disputed'),
          ],
        ];
      }

      // Add charge button
      $form['visits_wrapper']['visits'][$v]['charges_wrapper']['add_charge'] = [
        '#type' => 'submit',
        '#value' => $this->t('+ Add Another Charge'),
        '#name' => 'add_charge_' . $v,
        '#submit' => ['::addCharge'],
        '#ajax' => [
          'callback' => '::addChargeCallback',
          'wrapper' => 'charges-wrapper-' . $v,
        ],
        '#attributes' => ['class' => ['mb-btn-add-charge'], 'data-visit' => $v],
        '#limit_validation_errors' => [],
      ];
    }

    // Add visit button
    $form['visits_wrapper']['add_visit'] = [
      '#type' => 'submit',
      '#value' => $this->t('+ Add Another Visit'),
      '#submit' => ['::addVisit'],
      '#ajax' => [
        'callback' => '::addVisitCallback',
        'wrapper' => 'visits-wrapper',
      ],
      '#attributes' => ['class' => ['mb-btn-add-visit']],
      '#limit_validation_errors' => [],
    ];

    // ── SUBMIT ────────────────────────────────────────────────────────────────
    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Generate Summary & Download CSV'),
      '#attributes' => ['class' => ['mb-btn-submit']],
    ];

    return $form;
  }

  /**
   * AJAX callback: add a visit.
   */
  public function addVisitCallback(array &$form, FormStateInterface $form_state) {
    return $form['visits_wrapper'];
  }

  /**
   * Submit handler: increment visit count.
   */
  public function addVisit(array &$form, FormStateInterface $form_state) {
    $visit_count = $form_state->get('visit_count');
    $form_state->set('visit_count', $visit_count + 1);
    $form_state->setRebuild(TRUE);
  }

  /**
   * AJAX callback: add a charge to a specific visit.
   */
  public function addChargeCallback(array &$form, FormStateInterface $form_state) {
    $trigger = $form_state->getTriggeringElement();
    $v = $trigger['#attributes']['data-visit'];
    return $form['visits_wrapper']['visits'][$v]['charges_wrapper'];
  }

  /**
   * Submit handler: increment charge count for a visit.
   */
  public function addCharge(array &$form, FormStateInterface $form_state) {
    $trigger = $form_state->getTriggeringElement();
    $v = $trigger['#attributes']['data-visit'];
    $charge_count_key = 'charge_count_' . $v;
    $charge_count = $form_state->get($charge_count_key);
    $form_state->set($charge_count_key, $charge_count + 1);
    $form_state->setRebuild(TRUE);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Basic validation handled by #required fields.
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();

    // Store in session for summary page.
    $session = \Drupal::request()->getSession();
    $session->set('medical_bills_data', $values);

    $form_state->setRedirect('medical_bills.summary');
  }

}
