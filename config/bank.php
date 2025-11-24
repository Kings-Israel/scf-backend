<?php
return [
    // List of program configurations
    'programs_configurations' => [
        // Vendor Financing Configurations
        'Vendor Financing' => [
            'Anchor Finance Payable' => [
                'Advance Discount Account',
                'Discount Receivable Account',
                'Discount Income Account',
                'Unrealised Discount Account',
            ],
            'Anchor Finance Receivable' => [
                'Advance Discount Account',
                'Discount Receivable Account',
                'Discount Income Account',
                'Unrealised Discount Account',
            ],
            'Vendor Finance Receivable' => [
                'Advance Discount Account',
                'Discount Receivable Account',
                'Discount Income Account',
                'Unrealised Discount Account',
                'Fee Income Account',
                'Penal Discount Income Account',
                'Penal Discount Receivable Account',
            ]
        ],

        // Factoring With Recourse Configuration
        'Factoring With Recourse' => [
            'Advance Discount Account',
            'Discount Receivable Account',
            'Discount Income Account',
            'Unrealised Discount Account',
            'Fee Income Account',
            'Penal Discount Income Account',
            'Penal Discount Receivable Account',
        ],

        'Factoring Without Recourse' => [
            'Advance Discount Account',
            'Discount Receivable Account',
            'Discount Income Account',
            'Fee Income Account',
            'Unrealised Discount Account',
        ],

        // Dealer Financing Configuration
        'Dealer Financing' => [
            'Discount Receivable from Overdraft' => [
                'Description' => 'Select the GL Account Number used by the bank to Accrue Discount.'
            ],
            'Discount Income Account' => [
                'Description' => 'Select the GL Account Number used by the Bank to Realize Discount.'
            ],
            'Unrealised Discount Account' => [],
            'Fee Income Account' => [
                'Description' => 'If charging any fees on every Drawdown, then select respective GL where this Income will be recognized. No need to select any GL if not charging any Fees.'
            ],
            'Tax Account Number' => [],
            'Penal Discount Income Account' => [],
            'Penal Discount Receivable Account' => [],
        ]
    ],

    'repayment_priorities' => [
        'Vendor Financing' => [
            'Fees and Charges' => [
                'priority' => '0'
            ],
            'Interest' => [
                'priority' => '1'
            ],
            'Principal' => [
                'priority' => '2'
            ],
            'Penal Interest' => [
                'priority' => '3'
            ]
        ],
        'Dealer Financing' => [
            'Fees and Charges' => [
                'priority' => '0'
            ],
            'Other Debt Entries' => [
                'priority' => '1'
            ],
            'Penal Interest' => [
                'priority' => '2'
            ],
            'Interest' => [
                'priority' => '3'
            ],
            'Principal' => [
                'priority' => '4'
            ],
        ]
    ]
];
