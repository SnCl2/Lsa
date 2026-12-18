<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\User;
use App\Models\Valuer;
use App\Models\Work;
use App\Support\InvoiceHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanySettingsAndInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);

        return $user;
    }

    public function test_amount_to_words_formats_indian_rupees(): void
    {
        $this->assertSame(
            'INR Twenty Three Thousand Six Hundred Only',
            InvoiceHelper::amountToWords(23600.00)
        );
        $this->assertSame(
            'INR Three Thousand Six Hundred Only',
            InvoiceHelper::amountToWords(3600.00)
        );
        $this->assertSame(
            'INR One Lakh Twenty Five Thousand Fifty and Fifty Paise Only',
            InvoiceHelper::amountToWords(125050.50)
        );
        $this->assertSame(
            'SIDDHARTHA ROY',
            InvoiceHelper::stripParticularsPrefix('VALUATION FEES FOR SIDDHARTHA ROY', 'VALUATION FEES')
        );
        $this->assertSame(
            'SUBHANKAR MANDAL',
            InvoiceHelper::stripParticularsPrefix('SUBHANKAR MANDAL', 'VALUATION FEES')
        );
    }

    public function test_only_admins_can_view_and_update_company_settings(): void
    {
        $admin = $this->userWithRole('KKDA Admin', 'cs-admin@example.com');
        $accountant = $this->userWithRole('Accountant', 'cs-acc@example.com');

        $this->actingAs($accountant)->get(route('company-settings.edit'))->assertStatus(403);
        $this->actingAs($accountant)->put(route('company-settings.update'), [
            'company_name' => 'Blocked',
            'invoice_prefix' => 'KKDA',
            'invoice_padding' => 4,
            'default_gst_rate' => 18,
            'default_particulars_prefix' => 'VALUATION FEES',
        ])->assertStatus(403);

        $this->actingAs($admin)->get(route('company-settings.edit'))->assertStatus(200);

        $response = $this->actingAs($admin)->put(route('company-settings.update'), [
            'company_name' => 'KOUSHIK KUMAR DAS',
            'address_line' => "20/1, CHETLA HAT ROAD\nALIPORE, KOLKATA",
            'gstin' => '19AHAPD5062G1ZN',
            'pan' => 'AHAPD5062G',
            'state_name' => 'West Bengal',
            'state_code' => '19',
            'contact_numbers' => '9433240397',
            'emails' => 'kkdareport@gmail.com',
            'upi_id' => 'kkda@sbi',
            'upi_payee_name' => 'KOUSHIK KUMAR DAS',
            'bank_account_holder' => 'KOUSHIK KUMAR DAS',
            'bank_name' => 'SBI 38901755651',
            'bank_account_number' => '38901755651',
            'bank_branch_ifsc' => 'CHETLA BRANCH & SBIN0003691',
            'swift_or_vendor_id' => 'VENDOR ID-KOUS7211582',
            'invoice_prefix' => 'KKDA',
            'invoice_padding' => 4,
            'default_sac_code' => '998331',
            'default_gst_rate' => 18,
            'default_particulars_prefix' => 'VALUATION FEES',
            'jurisdiction_text' => 'SUBJECT TO KOLKATA JURISDICTION',
            'footer_note' => 'This is a Computer Generated Invoice',
        ]);

        $response->assertRedirect(route('company-settings.edit'));
        $setting = CompanySetting::current()->fresh();
        $this->assertSame('19AHAPD5062G1ZN', $setting->gstin);
        $this->assertSame('AHAPD5062G', $setting->pan);
        $this->assertSame('kkda@sbi', $setting->upi_id);
    }

    public function test_accountant_can_create_combined_invoice_and_download_pdf(): void
    {
        CompanySetting::create([
            'company_name' => 'KOUSHIK KUMAR DAS',
            'address_line' => "20/1, CHETLA HAT ROAD\nALIPORE, KOLKATA",
            'gstin' => '19AHAPD5062G1ZN',
            'pan' => 'AHAPD5062G',
            'state_name' => 'West Bengal',
            'state_code' => '19',
            'upi_id' => 'kkda@sbi',
            'upi_payee_name' => 'KOUSHIK KUMAR DAS',
            'bank_account_holder' => 'KOUSHIK KUMAR DAS',
            'bank_name' => 'SBI 38901755651',
            'bank_account_number' => '38901755651',
            'bank_branch_ifsc' => 'CHETLA BRANCH & SBIN0003691',
            'swift_or_vendor_id' => 'VENDOR ID-KOUS7211582',
            'invoice_prefix' => 'KKDA',
            'invoice_padding' => 4,
            'default_sac_code' => '998331',
            'default_gst_rate' => 18,
            'default_particulars_prefix' => 'VALUATION FEES',
        ]);

        // Seed an existing billed work with KKDA/26-27/0191 to confirm sequence increments
        Work::factory()->create([
            'result' => 'Positive',
            'is_billing_done' => true,
            'invoice_number' => 'KKDA/26-27/0191',
        ]);

        $work1 = Work::factory()->create([
            'name_of_applicant' => 'CITY ALLOYS PRIVATE LIMITED',
            'result' => 'Positive',
            'is_billing_done' => false,
        ]);
        $work2 = Work::factory()->create([
            'name_of_applicant' => 'EASTERN METALS LTD',
            'result' => '+ve',
            'is_billing_done' => false,
        ]);

        $accountant = $this->userWithRole('Accountant', 'inv-acc@example.com');
        $reporter = $this->userWithRole('Reporter', 'inv-rep@example.com');

        // Verify next invoice number endpoint
        $this->actingAs($accountant)
            ->getJson(route('account.nextInvoiceNumber', ['date' => '2026-11-27']))
            ->assertOk()
            ->assertJson(['invoice_number' => 'KKDA/26-27/0192']);

        $payload = [
            'work_ids' => [$work1->id, $work2->id],
            'invoice_number' => 'KKDA/26-27/0192',
            'invoice_date' => '2026-11-27',
            'reference_no_date' => 'SBI/NOV/2043 dt. 27-Nov-26',
            'buyers_order_no' => 'SBI, SME HOWRAH',
            'buyers_order_date' => '2026-11-27',
            'buyer_name' => 'City Alloys Private Limited',
            'buyer_address' => "Kaduvita Road\nBardhaman",
            'buyer_gstin' => '19AACCC4600R1ZE',
            'buyer_state_name' => 'West Bengal',
            'buyer_state_code' => '19',
            'payment_status' => 'Payment Due',
            'items' => [
                [
                    'work_id' => $work1->id,
                    'particulars' => 'VALUATION FEES FOR CITY ALLOYS PRIVATE LIMITED',
                    'hsn_sac' => '998331',
                    'gst_rate' => 18,
                    'taxable_amount' => 12000,
                ],
                [
                    'work_id' => $work2->id,
                    'particulars' => 'VALUATION FEES FOR EASTERN METALS LTD',
                    'hsn_sac' => '998331',
                    'gst_rate' => 18,
                    'taxable_amount' => 8000,
                ],
            ],
        ];

        // Non-billing role cannot create invoice
        $this->actingAs($reporter)
            ->postJson(route('account.createInvoice'), $payload)
            ->assertStatus(403);

        // Accountant creates combined invoice
        $res = $this->actingAs($accountant)
            ->postJson(route('account.createInvoice'), $payload);

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'invoice_number' => 'KKDA/26-27/0192',
            ]);

        $invoice = Invoice::with('items')->firstOrFail();
        $this->assertCount(2, $invoice->items);
        $this->assertSame(20000.0, (float) $invoice->taxable_value);
        $this->assertSame(1800.0, (float) $invoice->cgst_amount);
        $this->assertSame(1800.0, (float) $invoice->sgst_amount);
        $this->assertSame(0.0, (float) $invoice->igst_amount);
        $this->assertSame(23600.0, (float) $invoice->total_amount);

        // Both works are now marked billed with matching invoice metadata
        $fresh1 = $work1->fresh();
        $fresh2 = $work2->fresh();
        $this->assertTrue((bool) $fresh1->is_billing_done);
        $this->assertTrue((bool) $fresh2->is_billing_done);
        $this->assertSame($invoice->id, $fresh1->invoice_id);
        $this->assertSame($invoice->id, $fresh2->invoice_id);
        $this->assertSame('KKDA/26-27/0192', $fresh1->invoice_number);
        $this->assertSame('KKDA/26-27/0192', $fresh2->invoice_number);
        $this->assertSame(14160.0, (float) $fresh1->invoice_amount);
        $this->assertSame(9440.0, (float) $fresh2->invoice_amount);

        // Non-billing role cannot download PDF
        $this->actingAs($reporter)
            ->get(route('invoices.pdf', $invoice->id))
            ->assertStatus(403);

        // Accountant downloads PDF
        $pdfRes = $this->actingAs($accountant)->get(route('invoices.pdf', $invoice->id));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
    }

    public function test_cannot_create_invoice_if_any_selected_work_is_already_billed_or_not_positive(): void
    {
        $accountant = $this->userWithRole('Accountant', 'inv-guard@example.com');
        $billedWork = Work::factory()->create([
            'result' => 'Positive',
            'is_billing_done' => true,
        ]);
        $pendingWork = Work::factory()->create([
            'result' => 'Positive',
            'is_billing_done' => false,
        ]);

        $res = $this->actingAs($accountant)->postJson(route('account.createInvoice'), [
            'work_ids' => [$pendingWork->id, $billedWork->id],
            'invoice_number' => 'KKDA/26-27/0999',
            'invoice_date' => '2026-11-27',
            'buyer_name' => 'Test Buyer',
            'payment_status' => 'Payment Due',
            'items' => [
                [
                    'work_id' => $pendingWork->id,
                    'particulars' => 'VALUATION FEES',
                    'gst_rate' => 18,
                    'taxable_amount' => 1000,
                ],
                [
                    'work_id' => $billedWork->id,
                    'particulars' => 'VALUATION FEES',
                    'gst_rate' => 18,
                    'taxable_amount' => 1000,
                ],
            ],
        ]);

        $res->assertStatus(422);
        $this->assertSame(0, Invoice::count());
        $this->assertFalse((bool) $pendingWork->fresh()->is_billing_done);
    }

    public function test_bank_branch_user_gst_number_can_be_created_updated_and_appears_on_account(): void
    {
        $admin = $this->userWithRole('Super Admin', 'gst-admin@example.com');
        $bankRole = Role::firstOrCreate(['name' => 'Bank Branch']);
        $reporterRole = Role::firstOrCreate(['name' => 'Reporter']);

        // Create Bank Branch user with GST number
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'RAJARHAT RACPC',
            'email' => 'rajarhat@sbi.example.com',
            'password' => 'secret123',
            'roles' => [$bankRole->id],
            'gst_number' => ' 19aabcs1429b1zb ',
            'can_login' => 1,
        ])->assertRedirect(route('users.index'));

        $branchUser = User::where('email', 'rajarhat@sbi.example.com')->firstOrFail();
        $this->assertSame('19AABCS1429B1ZB', $branchUser->gst_number);

        // Create a positive pending work assigned to that Bank Branch
        $work = Work::factory()->create([
            'name_of_applicant' => 'BIPLAB SAHA',
            'bank_branch' => $branchUser->id,
            'result' => 'Positive',
            'is_billing_done' => false,
        ]);

        $accountPage = $this->actingAs($admin)->get(route('account.index'));
        $accountPage->assertOk();
        $accountPage->assertSee('19AABCS1429B1ZB', false);

        // Update Bank Branch GST number
        $this->actingAs($admin)->put(route('users.update', $branchUser->id), [
            'name' => 'RAJARHAT RACPC',
            'email' => 'rajarhat@sbi.example.com',
            'roles' => [$bankRole->id],
            'gst_number' => '19AACCC4600R1ZE',
            'can_login' => 1,
        ])->assertRedirect(route('users.index'));
        $this->assertSame('19AACCC4600R1ZE', $branchUser->fresh()->gst_number);

        // Changing away from Bank Branch clears gst_number
        $this->actingAs($admin)->put(route('users.update', $branchUser->id), [
            'name' => 'RAJARHAT RACPC',
            'email' => 'rajarhat@sbi.example.com',
            'roles' => [$reporterRole->id],
            'gst_number' => '19AACCC4600R1ZE',
            'can_login' => 1,
        ])->assertRedirect(route('users.index'));
        $this->assertNull($branchUser->fresh()->gst_number);
    }

    public function test_admin_can_create_dynamic_valuer_assign_to_work_and_render_all_three_formats(): void
    {
        $admin = $this->userWithRole('Super Admin', 'val-admin@example.com');
        $accountant = $this->userWithRole('Accountant', 'val-acc@example.com');

        // Accountant cannot access Valuer Settings
        $this->actingAs($accountant)->get(route('valuers.index'))->assertStatus(403);

        // Admin creates a new dynamic valuer 'e'
        $this->actingAs($admin)->post(route('valuers.store'), [
            'code' => 'e',
            'name' => 'Valuer E (Custom)',
            'invoice_format' => Valuer::FORMAT_ARUN_GST_TABLE,
            'invoice_number_format' => Valuer::NUMBER_FORMAT_FY,
            'is_active' => 1,
            'company_name' => 'CUSTOM VALUATION ASSOCIATES',
            'gstin' => '19ABCDE1234F1Z5',
            'pan' => 'ABCDE1234F',
            'state_name' => 'West Bengal',
            'state_code' => '19',
            'bank_name' => 'STATE BANK OF INDIA',
            'bank_account_number' => '12345678901',
            'bank_branch_ifsc' => 'KOLKATA | SBIN0000001',
            'invoice_prefix' => 'CVA',
            'invoice_padding' => 3,
            'default_sac_code' => '998331',
            'default_gst_rate' => 18,
            'default_taxable_amount' => 3000,
            'default_particulars_prefix' => 'Property Valuation Fees of',
        ])->assertRedirect(route('valuers.index'));

        $valuerE = Valuer::where('code', 'e')->firstOrFail();

        // Dynamic valuer 'e' appears in works.create and works can be created with valuer 'e'
        $this->actingAs($admin)->get(route('works.create'))
            ->assertOk()
            ->assertSee('Valuer E (Custom)');

        $this->actingAs($admin)->post(route('works.store'), [
            'name_of_applicant' => 'DYNAMIC VALUER APPLICANT',
            'number_of_applicants' => 1,
            'valuer' => 'e',
            'work_type' => 'Valuation',
            'result' => 'Positive',
        ])->assertRedirect(route('works.myWorks'));

        $workE = Work::where('name_of_applicant', 'DYNAMIC VALUER APPLICANT')->firstOrFail();
        $this->assertSame('e', $workE->valuer);

        // Valuer 'e' generates invoice in FORMAT_ARUN_GST_TABLE with 3-digit prefix CVA/YY-YY/001
        $nextE = $this->actingAs($accountant)->getJson(route('account.nextInvoiceNumber', [
            'valuer_id' => $valuerE->id,
            'date' => '2026-09-30',
        ]))->assertOk()->json('invoice_number');
        $this->assertSame('CVA/26-27/001', $nextE);

        $resE = $this->actingAs($accountant)->postJson(route('account.createInvoice'), [
            'work_ids' => [$workE->id],
            'valuer_id' => $valuerE->id,
            'invoice_number' => $nextE,
            'invoice_date' => '2026-09-30',
            'reference_no_date' => 'SBI/1 dt. 30-Sep-26',
            'buyer_name' => 'STATE BANK OF INDIA',
            'buyer_address' => 'SME BALLYGUNGE',
            'buyer_gstin' => '19AAACS8577K3ZK',
            'buyer_state_name' => 'West Bengal',
            'buyer_state_code' => '19',
            'payment_status' => 'Payment Due',
            'items' => [[
                'work_id' => $workE->id,
                'particulars' => 'Property Valuation Fees of DYNAMIC VALUER APPLICANT',
                'hsn_sac' => '998331',
                'gst_rate' => 18,
                'taxable_amount' => 4250,
            ]],
        ])->assertOk();

        $invE = Invoice::findOrFail($resE->json('invoice_id'));
        $this->assertSame(Valuer::FORMAT_ARUN_GST_TABLE, $invE->invoice_format);
        $this->assertSame(5015.0, (float) $invE->total_amount);

        $pdfE = $this->actingAs($accountant)->get(route('invoices.pdf', $invE->id));
        $pdfE->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfE->getContent());

        // Valuer 'b' (nabendu_non_gst) uses PREFIX/MON/SEQ and forces 0% GST
        $valuerB = Valuer::where('code', 'b')->firstOrFail();
        $workB = Work::factory()->create([
            'name_of_applicant' => 'MD. DAUD',
            'valuer' => 'b',
            'result' => 'Positive',
            'is_billing_done' => false,
        ]);

        $nextB = $this->actingAs($accountant)->getJson(route('account.nextInvoiceNumber', [
            'valuer_id' => $valuerB->id,
            'date' => '2026-07-18',
        ]))->assertOk()->json('invoice_number');
        $this->assertSame('ND/JUL/0001', $nextB);

        $resB = $this->actingAs($accountant)->postJson(route('account.createInvoice'), [
            'work_ids' => [$workB->id],
            'valuer_id' => $valuerB->id,
            'invoice_number' => $nextB,
            'invoice_date' => '2026-07-18',
            'reference_no_date' => 'SBI/1 dt. 18-Jul-26',
            'buyer_name' => 'STATE BANK OF INDIA',
            'buyer_address' => 'HLC KOLKATA',
            'buyer_pan' => 'AAACS8577K',
            'buyer_state_name' => 'West Bengal',
            'buyer_state_code' => '19',
            'payment_status' => 'Payment Due',
            'items' => [[
                'work_id' => $workB->id,
                'particulars' => 'Property Valuation Fees of MD. DAUD',
                'gst_rate' => 18, // Even if client passes 18, Non-GST valuer forces 0%
                'taxable_amount' => 3000,
            ]],
        ])->assertOk();

        $invB = Invoice::findOrFail($resB->json('invoice_id'));
        $this->assertSame(Valuer::FORMAT_NABENDU_NON_GST, $invB->invoice_format);
        $this->assertSame(0.0, (float) $invB->total_tax_amount);
        $this->assertSame(3000.0, (float) $invB->total_amount);

        $pdfB = $this->actingAs($accountant)->get(route('invoices.pdf', $invB->id));
        $pdfB->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfB->getContent());

        // Linked valuer cannot be deleted
        $this->actingAs($admin)->delete(route('valuers.destroy', $valuerE))
            ->assertRedirect(route('valuers.index'));
        $this->assertDatabaseHas('valuers', ['id' => $valuerE->id]);

        // Admin can preview all 4 invoice formats live
        foreach (array_keys(Valuer::FORMATS) as $formatKey) {
            $prevRes = $this->actingAs($admin)->get(route('valuers.format-preview', [
                'format' => $formatKey,
                'valuer_id' => $valuerE->id,
            ]));
            $prevRes->assertOk();
            $this->assertStringStartsWith('%PDF-', $prevRes->getContent());
        }
    }

    public function test_account_invoice_supports_work_type_heading_and_non_gst_docket_charges(): void
    {
        $accountant = $this->userWithRole('Accountant', 'docket-acc@example.com');
        $valuer = Valuer::where('code', 'a')->firstOrFail();

        $work1 = Work::factory()->create([
            'name_of_applicant' => 'RAVI KUMAR',
            'valuer' => 'a',
            'work_type' => 'Valuation',
            'result' => 'Positive',
            'is_billing_done' => false,
        ]);
        $work2 = Work::factory()->create([
            'name_of_applicant' => 'ANITA SEN',
            'valuer' => 'a',
            'work_type' => 'Estimate',
            'result' => 'Positive',
            'is_billing_done' => false,
        ]);

        // Account page renders per-row work type heading selector class and fixed Docket Charges inputs
        $this->actingAs($accountant)
            ->get(route('account.index'))
            ->assertOk()
            ->assertSee('ci-item-work-type', false)
            ->assertSee('id="ciDocketName"', false)
            ->assertSee('id="ciDocketCharge"', false)
            ->assertSee('id="ciDocketGst"', false);

        // Combined invoice with 2 different work types + Docket Charges = 1000 (0% GST enforced)
        $res = $this->actingAs($accountant)->postJson(route('account.createInvoice'), [
            'work_ids' => [$work1->id, $work2->id],
            'valuer_id' => $valuer->id,
            'invoice_number' => 'KKDA/26-27/0555',
            'invoice_date' => '2026-12-18',
            'buyer_name' => 'STATE BANK OF INDIA',
            'buyer_state_name' => 'West Bengal',
            'buyer_state_code' => '19',
            'payment_status' => 'Payment Due',
            'items' => [
                [
                    'work_id' => $work1->id,
                    'work_type' => 'Valuation',
                    'particulars' => 'RAVI KUMAR',
                    'hsn_sac' => '998331',
                    'gst_rate' => 18,
                    'taxable_amount' => 3000,
                ],
                [
                    'work_id' => $work2->id,
                    'work_type' => 'Estimate',
                    'particulars' => 'ANITA SEN',
                    'hsn_sac' => '998331',
                    'gst_rate' => 18,
                    'taxable_amount' => 2000,
                ],
                [
                    'work_id' => null,
                    'particulars' => 'Docket Charges - By post',
                    'hsn_sac' => null,
                    'gst_rate' => 18, // server must force 0% GST on docket charges
                    'taxable_amount' => 1000,
                ],
            ],
        ])->assertOk()->assertJson(['success' => true]);

        $invoice = Invoice::with('items')->findOrFail($res->json('invoice_id'));
        $this->assertCount(3, $invoice->items);

        $item1 = $invoice->items->firstWhere('work_id', $work1->id);
        $item2 = $invoice->items->firstWhere('work_id', $work2->id);
        $docketItem = $invoice->items->firstWhere('work_id', null);

        $this->assertSame('Valuation', $item1->work_type);
        $this->assertSame('VALUATION FEES', $item1->particulars_heading);
        $this->assertSame('Estimate', $item2->work_type);
        $this->assertSame('ESTIMATE FEES', $item2->particulars_heading);

        $this->assertNotNull($docketItem);
        $this->assertNull($docketItem->work_type);
        $this->assertNull($docketItem->particulars_heading);
        $this->assertSame('Docket Charges - By post', $docketItem->particulars);
        $this->assertNull($docketItem->hsn_sac);
        $this->assertSame(0.0, (float) $docketItem->gst_rate);
        $this->assertSame(1000.0, (float) $docketItem->taxable_amount);
        $this->assertSame(0.0, (float) $docketItem->cgst_amount);
        $this->assertSame(0.0, (float) $docketItem->sgst_amount);
        $this->assertSame(0.0, (float) $docketItem->igst_amount);
        $this->assertSame(1000.0, (float) $docketItem->total_amount);

        // Totals: (3000 + 2000) * 1.18 = 5900 + 1000 Docket (0% GST) = 6900
        $this->assertSame(6000.0, (float) $invoice->taxable_value);
        $this->assertSame(450.0, (float) $invoice->cgst_amount);
        $this->assertSame(450.0, (float) $invoice->sgst_amount);
        $this->assertSame(900.0, (float) $invoice->total_tax_amount);
        $this->assertSame(6900.0, (float) $invoice->total_amount);

        // Each work record stores its own fee + GST
        $freshWork1 = $work1->fresh();
        $this->assertSame(3000.0, (float) $freshWork1->amount_without_gst);
        $this->assertSame(540.0, (float) $freshWork1->gst_amount);
        $this->assertSame(3540.0, (float) $freshWork1->invoice_amount);

        $freshWork2 = $work2->fresh();
        $this->assertSame(2000.0, (float) $freshWork2->amount_without_gst);
        $this->assertSame(360.0, (float) $freshWork2->gst_amount);
        $this->assertSame(2360.0, (float) $freshWork2->invoice_amount);

        // PDF renders cleanly across all 4 formats for multi-heading + docket invoices
        foreach (array_keys(Valuer::FORMATS) as $fmt) {
            $invoice->update(['invoice_format' => $fmt]);
            $pdfRes = $this->actingAs($accountant)->get(route('invoices.pdf', $invoice->id));
            $pdfRes->assertOk();
            $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
        }

        // Verify kkda_tally HTML places HSN/SAC and GST Rate on the heading rows, not repeated on work rows, and renders Docket Charges
        $html = view('invoices.formats.kkda_tally', [
            'invoice' => $invoice->fresh('items.work', 'valuer'),
            'valuer' => $valuer,
            'company' => $invoice->company_snapshot,
            'logoDataUri' => null,
            'signatureDataUri' => null,
            'qrDataUri' => null,
            'amountInWords' => InvoiceHelper::amountToWords((float) $invoice->total_amount),
            'taxInWords' => InvoiceHelper::amountToWords((float) $invoice->total_tax_amount),
        ])->render();
        $this->assertStringContainsString('VALUATION FEES', $html);
        $this->assertStringContainsString('ESTIMATE FEES', $html);
        $this->assertStringContainsString('Docket Charges - By post', $html);
        $this->assertStringContainsString('1,000.00', $html);
        $this->assertSame(2, substr_count($html, '>998331<'));
        $this->assertSame(2, substr_count($html, '>18 %<'));

        // Heading depends solely on work_type, even on Valuer B (whose valuer prefix is different)
        $valuerB = Valuer::where('code', 'b')->firstOrFail();
        $workB = Work::factory()->create([
            'name_of_applicant' => 'VALUER B CLIENT',
            'valuer' => 'b',
            'work_type' => 'Valuation',
            'result' => 'Positive',
            'is_billing_done' => false,
        ]);

        $resB = $this->actingAs($accountant)->postJson(route('account.createInvoice'), [
            'work_ids' => [$workB->id],
            'valuer_id' => $valuerB->id,
            'invoice_number' => 'ND/DEC/0901',
            'invoice_date' => '2026-12-18',
            'buyer_name' => 'STATE BANK OF INDIA',
            'payment_status' => 'Payment Due',
            'items' => [[
                'work_id' => $workB->id,
                'particulars' => 'VALUER B CLIENT',
                'gst_rate' => 0,
                'taxable_amount' => 3000,
            ]],
        ])->assertOk();

        $invB = Invoice::with('items')->findOrFail($resB->json('invoice_id'));
        $this->assertSame('VALUATION FEES', $invB->items->first()->particulars_heading);
        $this->assertSame('VALUATION FEES', $invB->company_snapshot['default_particulars_prefix'] ?? null);
    }
}
