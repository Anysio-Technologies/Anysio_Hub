<?php

namespace App\Services;

use App\Support\Money;

use App\Enums\PaymentMethod;
use App\Models\DocumentTemplate;
use App\Models\PaymentDetail;
use App\Models\Product;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Fills a product's invoice or receipt layout the same way Anysio PMS does
 * (openDocumentPreview in the PMS layout): the item rows go into the
 * "Dynamic ... Items" table body, then {{ variable }} placeholders are replaced.
 */
class DocumentRenderer
{
    public function invoiceTemplate(SubscriptionInvoice $invoice): ?DocumentTemplate
    {
        return $invoice->documentTemplate
            ?? DocumentTemplate::activeFor($invoice->subscription?->product_id, 'invoice')
            // Every Anysio invoice looks the same: a product without its own layout uses the one another product sent.
            // Those layouts may have "RM" written in them, so an invoice in another currency gets the Hub's.
            ?? ($invoice->currency === 'MYR' ? DocumentTemplate::active()->where('category', 'invoice')->oldest()->orderBy('id')->first() : null);
    }

    public function receiptTemplate(SubscriptionPayment $payment): ?DocumentTemplate
    {
        return $payment->documentTemplate ?? DocumentTemplate::activeFor($payment->invoice->subscription?->product_id, 'receipt');
    }

    /** The invoice in the layout found by invoiceTemplate(), or in the Hub's own when there is none. */
    public function invoice(SubscriptionInvoice $invoice): string
    {
        $template = $this->invoiceTemplate($invoice);
        if (! $template) {
            return view('documents.invoice', [
                'invoice' => $invoice,
                'issuer' => $this->issuer($invoice),
                'organisation' => $invoice->user->ownedOrganisation(),
                'payTo' => PaymentDetail::current(),
            ])->render();
        }

        return $this->fill($template->html, $this->invoiceVariables($invoice), $this->rows($invoice), 'invoice');
    }

    public function receipt(SubscriptionPayment $payment, string $receiptNo, DocumentTemplate $template): string
    {
        $invoice = $payment->invoice;
        $date = ($payment->payment_date ?? $payment->reviewed_at ?? $payment->created_at)?->format('d/m/Y') ?? '—';
        $paid = $this->money($payment->amount, $invoice->currency);
        $total = $this->money($invoice->total_amount, $invoice->currency);
        $variables = array_merge($this->invoiceVariables($invoice), [
            'receipt_number' => $receiptNo, 'receipt_no' => $receiptNo,
            'issue_date' => $date, 'payment_date' => $date, 'receipt_date' => $date,
            // The item table shows the whole invoice; the totals are this payment.
            'subtotal_amount' => $total, 'invoice_total' => $total,
            'total_amount' => $paid, 'total' => $paid, 'amount_paid' => $paid, 'total_paid' => $paid, 'paid_amount' => $paid,
            'payment_method' => PaymentMethod::display($payment->method),
            'reference_no' => $payment->reference ?: '—',
            'issued_by_name' => $payment->reviewer?->name ?? 'N/A',
            'issued_by_email' => $payment->reviewer?->email ?? 'N/A',
            'issued_by_phone' => 'N/A',
        ]);

        return $this->fill($template->html, $variables, $this->rows($invoice), 'receipt');
    }

    /** The variables PMS gives a subscription invoice (InvoiceService::getInvoiceVariables). */
    public function invoiceVariables(SubscriptionInvoice $invoice): array
    {
        $invoice->loadMissing(['user', 'subscription.plan', 'subscription.product']);
        $issuer = $this->issuer($invoice);
        $customer = $invoice->user;
        $phone = $customer?->phone ?? null;

        return [
            'invoice_no' => $invoice->invoice_no,
            'invoice_type' => 'Subscription',
            'billing_period' => $invoice->period?->format('F Y') ?? 'N/A',
            'invoice_date' => $invoice->created_at?->format('d/m/Y') ?? 'N/A',
            'invoice_duedate' => $invoice->due_date?->format('d/m/Y') ?? 'N/A',
            'invoice_status' => strtoupper($invoice->status),
            'remarks' => '—',
            'total_amount' => $this->money($invoice->total_amount, $invoice->currency),
            'amount_paid' => $this->money($invoice->amount_paid, $invoice->currency),
            'amount_balance' => $this->money($invoice->amount_balance, $invoice->currency),
            // Templates that write the currency themselves use these instead of a fixed "RM".
            'currency' => $invoice->currency,
            'currency_prefix' => trim(Money::prefix($invoice->currency)),
            'tenant_name' => $customer?->name, 'user_name' => $customer?->name,
            'tenant_phone' => $phone, 'user_phone' => $phone,
            'tenant_email' => $customer?->email, 'user_email' => $customer?->email,
            'property_unit_details' => 'N/A',
            'package_name' => $invoice->subscription?->plan?->name ?? 'subscription',
            'owner_name' => $issuer['name'] ?? null, 'company_name' => $issuer['name'] ?? null,
            'owner_phone' => $issuer['phone'] ?? null, 'company_phone' => $issuer['phone'] ?? null,
            'owner_email' => $issuer['email'] ?? null, 'company_email' => $issuer['email'] ?? null,
            'company_address' => $issuer['address'] ?? null,
            'company_registration_no' => $issuer['registration_no'] ?? null,
        ];
    }

    /** Who issues the invoice. Anysio bills for every product, so the details one product sent serve the others too. */
    private function issuer(SubscriptionInvoice $invoice): array
    {
        $issuer = $invoice->subscription?->product?->document_issuer
            ?: Product::whereNotNull('document_issuer')->orderBy('sort_order')->first()?->document_issuer
            ?: [];

        return $issuer + ['name' => PaymentDetail::current()->company];
    }

    private function rows(SubscriptionInvoice $invoice): string
    {
        $amount = Money::format($invoice->total_amount, $invoice->currency);
        $description = e($invoice->description ?: 'Subscription');

        return '<tr style="border-bottom: 1px solid #e2e8f0;">'
            .'<td style="padding: 12px 15px; color: #0f172a;">'.$description.'</td>'
            .'<td style="padding: 12px 15px; text-align: center; color: #475569;">1</td>'
            .'<td style="padding: 12px 15px; text-align: right; color: #475569;">'.$amount.'</td>'
            .'<td style="padding: 12px 15px; text-align: right; color: #0f172a; font-weight: 500;">'.$amount.'</td>'
            .'</tr>';
    }

    private function fill(string $html, array $variables, string $rows, string $type): string
    {
        $html = $this->insertRows($html, $rows, $type);

        foreach ($variables as $key => $value) {
            $text = ($value === null || $value === '') ? 'N/A' : (string) $value;
            $space = '[\s\x{200B}-\x{200D}\x{FEFF}]*';
            $pattern = '/(?:\{|&#123;|&lcub;){1,2}'.$space.preg_quote($key, '/').$space.'(?:\}|&#125;|&rcub;){1,2}/iu';
            $html = preg_replace_callback($pattern, fn () => e($text), $html) ?? $html;
        }

        return $html;
    }

    private function insertRows(string $html, string $rows, string $type): string
    {
        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $doc->loadHTML('<?xml encoding="utf-8"?><div id="anysio-document-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (! $loaded) {
            return $html;
        }
        $xpath = new DOMXPath($doc);

        // The editor highlights placeholders; the printed document should not.
        foreach ($xpath->query('//*[@data-variable or contains(concat(" ", normalize-space(@class), " "), " gjs-variable-tag ")]') as $element) {
            if (! in_array($element->getAttribute('data-variable'), ['invoice_duedate', 'invoice_status'], true)) {
                $element->setAttribute('style', trim($element->getAttribute('style').';background-color: transparent; color: inherit; padding: 0', ';'));
            }
        }

        $tbody = null;
        foreach ($xpath->query('//td|//th|//span|//div|//p') as $element) {
            $text = $element->textContent;
            if ((str_contains($text, '⚙️') || str_contains($text, 'Dynamic Receipt Items') || str_contains($text, 'Dynamic Invoice Items'))
                && ($found = $xpath->query('ancestor-or-self::tbody[1]', $element)->item(0))) {
                $tbody = $found;
                break;
            }
        }
        $tbody ??= $xpath->query('//tbody[starts-with(@id, "dynamic-'.$type.'-tbody")]')->item(0)
            ?? $xpath->query('//tbody[starts-with(@id, "dynamic-receipt-tbody") or starts-with(@id, "dynamic-invoice-tbody")]')->item(0);

        if ($tbody instanceof DOMElement) {
            while ($tbody->firstChild) {
                $tbody->removeChild($tbody->firstChild);
            }
            $fragment = $doc->createDocumentFragment();
            $rowsDoc = new DOMDocument;
            $rowsDoc->loadHTML('<?xml encoding="utf-8"?><table><tbody>'.$rows.'</tbody></table>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR);
            foreach ($rowsDoc->getElementsByTagName('tbody')->item(0)->childNodes as $row) {
                $fragment->appendChild($doc->importNode($row, true));
            }
            $tbody->appendChild($fragment);
        }

        $root = $doc->getElementById('anysio-document-root') ?? $xpath->query('//div[@id="anysio-document-root"]')->item(0);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    /** "1,234.00" without the prefix, as PMS templates put "RM" in front themselves. */
    private function money(int $amount, string $currency = Money::DEFAULT_CURRENCY): string
    {
        return number_format(Money::toUnits($amount, $currency), Money::decimals($currency));
    }
}
