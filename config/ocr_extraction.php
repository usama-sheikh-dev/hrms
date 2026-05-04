<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OCR Field Extraction Patterns
    |--------------------------------------------------------------------------
    |
    | Regex patterns for extracting specific fields from OCR text.
    | Each pattern should capture the field value in the first capture group.
    |
    */

    'patterns' => [
        // NTN Number: Format XXXXXXX-X (7 digits, dash, 1 digit)
        'ntn_number' => [
            '/\b(\d{7}-\d{1})\b/',
            '/NTN[:\s]*(\d{7}-\d{1})/i',
            '/National[-\s]*Tax[-\s]*Number[:\s]*(\d{7}-\d{1})/i',
            '/Tax[-\s]*Number[:\s]*(\d{7}-\d{1})/i',
        ],

        // Registration Number: Various formats depending on document type
        'registration_number' => [
            // General patterns
            '/Registration[-\s]*Number[:\s]*([A-Z0-9\-]+)/i',
            '/Reg[.\s]*No[.:\s]*([A-Z0-9\-]+)/i',
            '/Reg[-\s]*Number[:\s]*([A-Z0-9\-]+)/i',
            '/Certificate[-\s]*No[.:\s]*([A-Z0-9\-]+)/i',
            '/Cert[.\s]*No[.:\s]*([A-Z0-9\-]+)/i',
            // SECP format (for companies)
            '/SECP[-\s]*([A-Z0-9\-]+)/i',
            // Firm registration format
            '/Firm[-\s]*No[.:\s]*([A-Z0-9\-]+)/i',
        ],

        // Sales Tax Number: Various formats (Pakistan STRN typically 13 digits, may have dashes/spaces)
        'sales_tax_number' => [
            '/Sales[-\s]*Tax[-\s]*Number[:\s]*([0-9\-\s]{10,20})/i',
            '/STN[:\s]*([0-9\-\s]{10,20})/i',
            '/Sales[-\s]*Tax[-\s]*Reg[.\s]*No[.:\s]*([0-9\-\s]{10,20})/i',
            '/SRB[-\s]*([0-9\-\s]{10,20})/i',
            '/STRN[:\s]*([0-9\-\s]{10,20})/i',
            '/Sales[-\s]*Tax[-\s]*Registration[-\s]*Number[:\s]*([0-9\-\s]{10,20})/i',
            // Standalone 13-digit number pattern (common STRN format)
            '/\b(\d{13})\b/',
            // Pattern with dashes: XXX-XXX-XXX-XXX-X
            '/\b(\d{3}[-\s]?\d{3}[-\s]?\d{3}[-\s]?\d{3}[-\s]?\d{1})\b/',
        ],

        // CNIC: Format 12345-1234567-1
        'cnic' => [
            '/\b(\d{5}-\d{7}-\d{1})\b/',
            '/CNIC[:\s]*(\d{5}-\d{7}-\d{1})/i',
            '/National[-\s]*ID[:\s]*(\d{5}-\d{7}-\d{1})/i',
            '/Identity[-\s]*Card[:\s]*(\d{5}-\d{7}-\d{1})/i',
        ],

        // Branch Name: Various formats
        'branch_name' => [
            '/Branch[-\s]*Name[:\s]*([A-Za-z0-9\s\-\.]+)/i',
            '/Branch[:\s]*([A-Za-z0-9\s\-\.]+)/i',
            '/Branch[-\s]*Code[:\s]*\d+[-\s]*([A-Za-z0-9\s\-\.]+)/i',
        ],

        // Account Title: Various formats
        'account_title' => [
            '/Account[-\s]*Title[:\s]*([A-Za-z0-9\s\-\.&,]+)/i',
            '/Account[-\s]*Holder[-\s]*Name[:\s]*([A-Za-z0-9\s\-\.&,]+)/i',
            '/Account[-\s]*Name[:\s]*([A-Za-z0-9\s\-\.&,]+)/i',
            '/Title[:\s]*([A-Za-z0-9\s\-\.&,]+)/i',
        ],

        // Account Number: Numeric, typically 8-20 digits
        'account_number' => [
            '/Account[-\s]*Number[:\s]*(\d{8,20})/i',
            '/Account[-\s]*No[.:\s]*(\d{8,20})/i',
            '/A\/C[-\s]*No[.:\s]*(\d{8,20})/i',
            '/Account[-\s]*#\s*(\d{8,20})/i',
        ],

        // IBAN Number: Format PKXX XXXX XXXX XXXX XXXX XXXX (24 characters)
        'iban_number' => [
            '/IBAN[:\s]*([A-Z]{2}\d{2}[A-Z0-9]{4}\d{16})/i',
            '/IBAN[-\s]*Number[:\s]*([A-Z]{2}\d{2}[A-Z0-9]{4}\d{16})/i',
            '/International[-\s]*Bank[-\s]*Account[-\s]*Number[:\s]*([A-Z]{2}\d{2}[A-Z0-9]{4}\d{16})/i',
            '/\b(PK\d{2}[A-Z0-9]{4}\d{16})\b/i',
        ],

        // Dates: Multiple formats
        'dates' => [
            // DD-MM-YYYY
            '/\b(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})\b/',
            // YYYY-MM-DD
            '/\b(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})\b/',
            // DD Month YYYY (e.g., 15 January 2024)
            '/\b(\d{1,2})[-\s]+(January|February|March|April|May|June|July|August|September|October|November|December)[-\s]+(\d{4})\b/i',
            // Month DD, YYYY (e.g., January 15, 2024)
            '/(January|February|March|April|May|June|July|August|September|October|November|December)[-\s]+(\d{1,2}),?[-\s]+(\d{4})\b/i',
        ],

        // Issue Date patterns
        'issue_date' => [
            '/Issue[-\s]*Date[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
            '/Date[-\s]*of[-\s]*Issue[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
            '/Issued[-\s]*on[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
            '/Dated[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
        ],

        // Registration Date patterns
        'registration_date' => [
            '/Registration[-\s]*Date[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
            '/Date[-\s]*of[-\s]*Registration[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
            '/Registered[-\s]*on[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
        ],

        // Lease dates
        'lease_start_date' => [
            '/Lease[-\s]*Start[-\s]*Date[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
            '/Start[-\s]*Date[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
            '/Commencement[-\s]*Date[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
        ],

        'lease_end_date' => [
            '/Lease[-\s]*End[-\s]*Date[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
            '/Expiry[-\s]*Date[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
            '/Termination[-\s]*Date[:\s]*(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})/i',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Document Type Detection Keywords
    |--------------------------------------------------------------------------
    |
    | Keywords to identify document types from text content or file path.
    |
    */

    'document_types' => [
        'ntn_certificate' => [
            'keywords' => ['ntn', 'national tax number', 'income tax', 'fbr', 'federal board of revenue'],
            'file_keywords' => ['ntn', 'tax', 'fbr'],
        ],

        'registration_certificate' => [
            'keywords' => ['registration certificate', 'certificate of registration', 'registered', 'secp', 'registrar'],
            'file_keywords' => ['registration', 'certificate', 'reg'],
        ],

        'certificate_of_incorporation' => [
            'keywords' => ['certificate of incorporation', 'incorporated', 'incorporation'],
            'file_keywords' => ['incorporation', 'incorporate'],
        ],

        'lease_agreement' => [
            'keywords' => ['lease agreement', 'rental agreement', 'lease deed', 'tenancy agreement', 'lessor', 'lessee'],
            'file_keywords' => ['lease', 'rental', 'rent'],
        ],

        'principal_cnic_front' => [
            'keywords' => ['cnic', 'national identity card', 'identity card', 'principal'],
            'file_keywords' => ['cnic', 'principal'],
        ],

        'signatory_cnic_copy_front' => [
            'keywords' => ['cnic', 'national identity card', 'identity card', 'signatory'],
            'file_keywords' => ['cnic', 'signatory'],
        ],

        'bank_statement' => [
            'keywords' => ['bank statement', 'statement', 'account statement', 'bank account', 'transaction', 'balance'],
            'file_keywords' => ['bank', 'statement'],
        ],

        'sales_tax_certificate' => [
            'keywords' => ['sales tax', 'stn', 'srb', 'sales tax registration'],
            'file_keywords' => ['sales_tax', 'stn', 'srb'],
        ],

        'partnership_deed' => [
            'keywords' => ['partnership deed', 'partnership agreement', 'partners'],
            'file_keywords' => ['partnership'],
        ],

        'trust_deed' => [
            'keywords' => ['trust deed', 'trust', 'trustee'],
            'file_keywords' => ['trust'],
        ],

        'memorandum_of_association' => [
            'keywords' => ['memorandum of association', 'moa', 'memorandum'],
            'file_keywords' => ['memorandum', 'moa'],
        ],

        'articles_of_association' => [
            'keywords' => ['articles of association', 'aoa', 'articles'],
            'file_keywords' => ['articles', 'aoa'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Field Extraction Confidence Scoring
    |--------------------------------------------------------------------------
    |
    | Rules for calculating confidence scores based on pattern matches.
    |
    */

    'confidence_rules' => [
        'exact_match' => 1.0,      // Exact format match
        'keyword_match' => 0.9,     // Match with keyword context
        'pattern_match' => 0.8,     // Pattern match without context
        'partial_match' => 0.6,     // Partial pattern match
    ],
];