<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['sometimes', 'exists:customers,id'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'invoice_number' => ['sometimes', 'string', 'max:50', Rule::unique('invoices')->ignore($this->invoice)],
            'issue_date' => ['sometimes', 'date'],
            'due_date' => ['sometimes', 'date', 'after_or_equal:issue_date'],
            'status' => ['sometimes', Rule::in(['draft', 'sent', 'paid', 'overdue'])],
        ];
    }
}
