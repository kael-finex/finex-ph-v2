<?php

namespace Database\Seeders;

use App\Models\Industry;
use App\Models\IndustryChecklistTemplate;
use App\Models\IndustryRequirementMapping;
use App\Models\RequirementCatalogItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IndustryChecklist75Seeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $endorsementItems = [
                'E01' => 'Loan Application Form',
                'E02' => 'Data Privacy Consent (Signed)',
                'E03' => 'Valid IDs',
                'E04' => 'Proof of Address — Business',
                'E05' => 'Proof of Address — Borrowers',
                'E06' => 'Credit Life Insurance Application',
                'E07' => 'DTI / SEC Registration',
                'E08' => 'Articles and By-Laws',
                'E09' => 'GIS',
                'E10' => 'Mayor’s Permit',
                'E11' => 'BIR Form 2303',
                'E12' => 'Barangay Permit',
                'E13' => 'Business Profile',
                'E14' => 'Audited Financial Statements (latest 3 years)',
                'E15' => 'ITR (latest 3 years)',
                'E16' => 'Existing Loan Schedule',
                'E17' => 'Bank Account & Authorised Signatory Disclosure Form',
                'E18' => 'Bank Statements (newest to oldest)',
                'E19' => 'Internal CI Report',
                'E20' => 'CRIF eKYC Checklist',
                'E21' => 'CRIF/CIC/NFIS/BAP/Loandex — Business',
                'E22' => 'CRIF/CIC/NFIS/BAP/Loandex — Borrower 1',
                'E23' => 'CRIF/CIC/NFIS/BAP/Loandex — Borrower 2',
                'E24' => 'AML / PEP / Sanctions Screening / Court Filings',
                'E25' => 'Adverse Media / Social Media / Online Search',
                'E26' => '(CRO) First Call / Interview Report',
            ];

            $completionItems = [
                'C01' => 'In-House Financial Statements',
                'C02' => 'Interim Financial Statements (Q1 / Q2 / Q3 / Q4)',
                'C03' => 'Aging Receivables',
                'C04' => 'Aging Payables',
                'C05' => 'Trade References',
                'C06' => 'Purchase Orders',
                'C07' => 'Contracts/Award Letter(s)',
                'C08' => 'Sales Invoices',
                'C09' => 'Secretary’s Certificate / Board Resolution',
                'C10' => 'Bank Statement Analysis',
                'C11' => 'Financial Statement Analysis',
                'C12' => 'Cash Flow Analysis',
                'C13' => 'Borrowing Data / Debt Service Capacity Analysis',
                'C14' => 'Ratio Analysis',
                'C15' => '(CRO) Call Report — Secondary Interview & Visitation',
                'C16' => '(CRO) Borrowing Data Sheet',
                'C17' => 'Business Verification Report — External CI',
                'C18' => 'Residence Verification Report — External CI',
                'C19' => 'BPLO and Barangay Verification',
                'C20' => 'Geo-tagged Photos',
                'C21' => 'Google Maps Printout',
                'C22' => 'Compliance File Review Certification',
            ];

            $commonCatalogIds = [];
            $coreMandatoryEndorsement = ['E01', 'E02', 'E03', 'E26'];
            foreach ($endorsementItems as $code => $title) {
                $level = in_array($code, $coreMandatoryEndorsement, true) ? 'required' : 'if_applicable';
                $item = RequirementCatalogItem::query()->updateOrCreate(
                    ['item_code' => $code],
                    [
                        'pack_group' => 'endorsement',
                        'title' => $title,
                        'default_requirement_level' => $level,
                        'cad_review_status' => 'approved',
                        'cad_review_notes' => 'Common Endorsement Pack item from FINEX_Document_Report_Only(1).docx',
                        'is_active' => true,
                    ],
                );
                $commonCatalogIds[] = ['id' => $item->id, 'pack_group' => 'endorsement', 'level' => $level, 'approval' => 'approved'];
            }

            foreach ($completionItems as $code => $title) {
                $item = RequirementCatalogItem::query()->updateOrCreate(
                    ['item_code' => $code],
                    [
                        'pack_group' => 'completion',
                        'title' => $title,
                        'default_requirement_level' => 'required',
                        'cad_review_status' => 'approved',
                        'cad_review_notes' => 'Common Completion Pack item from FINEX_Document_Report_Only(1).docx',
                        'is_active' => true,
                    ],
                );
                $commonCatalogIds[] = ['id' => $item->id, 'pack_group' => 'completion', 'level' => 'required', 'approval' => 'approved'];
            }

            foreach ($this->industriesData() as $index => $entry) {
                $num = $index + 1;
                $code = sprintf('IND-%02d', $num);
                $checklistCode = sprintf('%02d', $num);

                // Match existing industry by code or exact name to avoid duplicates
                $industry = Industry::query()
                    ->where('code', $code)
                    ->orWhere('name', $entry['name'])
                    ->first();

                if ($industry) {
                    $industry->update([
                        'code' => $code,
                        'name' => $entry['name'],
                        'description' => "FINEX File Checklist {$checklistCode} ({$entry['name']}) — Draft for internal approval",
                        'is_active' => true,
                    ]);
                } else {
                    $industry = Industry::query()->create([
                        'code' => $code,
                        'name' => $entry['name'],
                        'description' => "FINEX File Checklist {$checklistCode} ({$entry['name']}) — Draft for internal approval",
                        'is_active' => true,
                    ]);
                }

                $template = IndustryChecklistTemplate::query()->updateOrCreate(
                    ['industry_id' => $industry->id, 'version_no' => 1],
                    [
                        'status' => 'draft_internal_approval',
                        'source_reference' => 'FINEX_Document_Report_Only(1).docx',
                        'checklist_code' => $checklistCode,
                        'is_active' => true,
                    ],
                );

                // Map 48 common requirements (no duplicate catalog items)
                $sortOrder = 1;
                foreach ($commonCatalogIds as $common) {
                    IndustryRequirementMapping::query()->updateOrCreate(
                        [
                            'template_id' => $template->id,
                            'requirement_catalog_item_id' => $common['id'],
                        ],
                        [
                            'industry_id' => $industry->id,
                            'pack_group' => $common['pack_group'],
                            'requirement_level' => $common['level'],
                            'approval_status' => $common['approval'],
                            'responsible_role' => $common['pack_group'] === 'endorsement' ? 'Client Relations Officer' : 'Credit Assessment Department',
                            'sort_order' => $sortOrder++,
                        ],
                    );
                }

                // Map 5 industry-specific proposed Completion items
                foreach ($entry['items'] as $pIndex => $proposedTitle) {
                    $proposedCode = sprintf('IND%02d-P%02d', $num, $pIndex + 1);
                    $proposedCatalog = RequirementCatalogItem::query()->updateOrCreate(
                        ['item_code' => $proposedCode],
                        [
                            'pack_group' => 'industry_proposed',
                            'title' => $proposedTitle,
                            'default_requirement_level' => 'if_applicable',
                            'cad_review_status' => 'provisional_draft',
                            'cad_review_notes' => "Industry-specific proposed Completion item for {$entry['name']} (Draft for internal approval)",
                            'is_active' => true,
                        ],
                    );

                    IndustryRequirementMapping::query()->updateOrCreate(
                        [
                            'template_id' => $template->id,
                            'requirement_catalog_item_id' => $proposedCatalog->id,
                        ],
                        [
                            'industry_id' => $industry->id,
                            'pack_group' => 'industry_proposed',
                            'requirement_level' => 'if_applicable',
                            'approval_status' => 'provisional_draft',
                            'responsible_role' => 'Credit Assessment Department',
                            'sort_order' => $sortOrder++,
                        ],
                    );
                }
            }
        });
    }

    /**
     * All 75 industries and 5 proposed completion items each from FINEX_Document_Report_Only(1).docx.
     *
     * @return array<int, array{name: string, items: array<int, string>}>
     */
    private function industriesData(): array
    {
        return [
            ['name' => 'TRANSPORT / LOGISTICS', 'items' => ['Fleet register', 'Vehicle operating permits', 'Hauling and delivery contracts', 'Waybills and trip revenue', 'Fuel and maintenance costs']],
            ['name' => 'TRADING / DISTRIBUTION', 'items' => ['Supplier and distributor agreements', 'Inventory by SKU', 'Warehouse leases', 'Purchase and sales registers', 'Customer concentration']],
            ['name' => 'TOURISM & HOSPITALITY', 'items' => ['Tourism accreditation if applicable', 'Property operating permits', 'Booking and occupancy reports', 'Travel partner agreements', 'Seasonal revenue']],
            ['name' => 'PRINTING & OFFICE SUPPLIES', 'items' => ['Printing equipment register', 'Print job orders', 'Paper and ink inventory', 'Office supply contracts', 'Production and job costing']],
            ['name' => 'MEDICAL SUPPLIES', 'items' => ['Applicable FDA establishment authorization', 'Product authorizations where required', 'Hospital supply contracts', 'Batch and expiry inventory', 'Storage and traceability records']],
            ['name' => 'MANPOWER', 'items' => ['Applicable DOLE registration', 'Manpower service contracts', 'Deployed headcount', 'Payroll and remittance summaries', 'Timesheets and client billings']],
            ['name' => 'INFORMATION AND COMMUNICATIONS TECHNOLOGY (ICT)', 'items' => ['ICT service contracts', 'Network and equipment register', 'Vendor agreements', 'Project backlog', 'Service level performance']],
            ['name' => 'CONSTRUCTION', 'items' => ['Applicable PCAB license', 'Project contracts and notices to proceed', 'Progress billings', 'Retention and variation orders', 'Equipment and subcontractor schedules']],
            ['name' => 'AUTO SUPPLIES', 'items' => ['Parts supplier agreements', 'SKU inventory and aging', 'Dealer contracts', 'Warranty and returns', 'Parts sales by category']],
            ['name' => 'NONPROFIT', 'items' => ['Board authority to borrow', 'Grant and donor agreements', 'Restricted fund schedule', 'Program budgets', 'Unrestricted cash flow']],
            ['name' => 'TELECOM', 'items' => ['Applicable NTC authorizations', 'Network asset register', 'Interconnection agreements', 'Subscriber and revenue reports', 'Network maintenance costs']],
            ['name' => 'TRAVEL', 'items' => ['Applicable travel agency accreditation', 'Airline and tour partner contracts', 'Booking and ticketing reports', 'Refund liabilities', 'Seasonal cash flow']],
            ['name' => 'MEDIA AND ENTERTAINMENT', 'items' => ['Content rights agreements', 'Production and sponsorship contracts', 'Audience and platform reports', 'Project budgets', 'Royalty obligations']],
            ['name' => 'RETAIL', 'items' => ['Store leases and branch list', 'POS sales reports', 'Inventory aging', 'Supplier terms', 'Returns and shrinkage']],
            ['name' => 'FOOD & BEVERAGE', 'items' => ['Applicable sanitary and food permits', 'Menu or product sales mix', 'Ingredient supplier contracts', 'Expiry and spoilage reports', 'Outlet operating costs']],
            ['name' => 'LOGISTICS', 'items' => ['Warehouse and freight contracts', 'Shipment and delivery records', 'Fleet or subcontractor schedule', 'Warehouse occupancy', 'Freight margin analysis']],
            ['name' => 'FINANCE', 'items' => ['Applicable regulatory authorization', 'Financial product and portfolio summary', 'Funding maturity schedule', 'Delinquency and impairment reports', 'Liquidity analysis']],
            ['name' => 'MARKETING', 'items' => ['Client campaign contracts', 'Retainer and project pipeline', 'Media vendor agreements', 'Campaign billing reports', 'Client concentration']],
            ['name' => 'HEALTHCARE', 'items' => ['Applicable facility and professional licenses', 'Payer or HMO contracts', 'Aggregate service volumes', 'Equipment and maintenance register', 'Payer receivables']],
            ['name' => 'SEMICONDUCTORS', 'items' => ['Plant operating permits where applicable', 'Fabrication or assembly equipment register', 'Customer supply contracts', 'Yield and capacity reports', 'Raw material and finished goods inventory']],
            ['name' => 'SAAS', 'items' => ['Subscription agreements', 'MRR and ARR reports', 'Churn and retention', 'Hosting vendor agreements', 'Customer acquisition and service costs']],
            ['name' => 'ECOMMERCE', 'items' => ['Marketplace seller agreements', 'Platform settlement reports', 'SKU inventory', 'Returns and chargebacks', 'Fulfillment and advertising costs']],
            ['name' => 'CRM', 'items' => ['CRM license and implementation contracts', 'Subscription renewal schedule', 'Customer retention reports', 'Integration vendor agreements', 'Support and hosting costs']],
            ['name' => 'ERP', 'items' => ['ERP implementation contracts', 'Milestone acceptance and billings', 'License renewal schedule', 'Project backlog', 'Implementation staffing costs']],
            ['name' => 'VENTURE CAPITAL', 'items' => ['Fund governing documents', 'Investor commitments and capital calls', 'Portfolio valuation reports', 'Exit and distribution schedule', 'Fund liquidity and borrowing restrictions']],
            ['name' => 'TRANSPORTATION', 'items' => ['Applicable operator permits', 'Vehicle ownership or leases', 'Route and passenger contracts', 'Trip and fare revenue', 'Fleet maintenance costs']],
            ['name' => 'TELEVISION', 'items' => ['Applicable broadcast authorizations', 'Programming rights', 'Advertising contracts', 'Audience ratings reports', 'Production and transmission costs']],
            ['name' => 'TELECOMMUNICATIONS', 'items' => ['Applicable operating and spectrum authorizations', 'Tower and fiber leases', 'Bandwidth contracts', 'Subscriber and ARPU reports', 'Network capex schedule']],
            ['name' => 'TECHNOLOGY', 'items' => ['Product and IP ownership records', 'Customer and vendor contracts', 'Development roadmap and backlog', 'Revenue by product', 'Research and development costs']],
            ['name' => 'SPORTS', 'items' => ['Venue and league agreements', 'Sponsorship contracts', 'Membership and ticket sales', 'Event calendar and budgets', 'Facility equipment register']],
            ['name' => 'SOFTWARE', 'items' => ['Software IP and license agreements', 'Development and maintenance contracts', 'License sales and renewals', 'Project backlog', 'Developer and hosting costs']],
            ['name' => 'SOAP & DETERGENT', 'items' => ['Applicable product and establishment authorizations', 'Formulation quality records', 'Raw material supplier agreements', 'Batch inventory', 'Production yield and costs']],
            ['name' => 'SERVICE', 'items' => ['Service contracts and retainers', 'Client roster', 'Service delivery and billing reports', 'Staff and subcontractor schedule', 'Receivable aging by client']],
            ['name' => 'SECURITIES & COMMODITY EXCHANGES', 'items' => ['Applicable exchange authorization', 'Member and clearing agreements', 'Trading volume and fee reports', 'Settlement risk reports', 'Liquidity and compliance reports']],
            ['name' => 'RETAIL & WHOLESALE', 'items' => ['Branch and warehouse leases', 'Wholesale customer agreements', 'POS and bulk sales reports', 'Inventory turnover', 'Supplier credit terms']],
            ['name' => 'REAL ESTATE DEVELOPMENT', 'items' => ['Land title or development rights', 'Applicable project approvals and licenses', 'Unit sales and collection schedules', 'Construction budget and progress', 'Encumbrance schedule']],
            ['name' => 'PUBLISHING', 'items' => ['Publishing and author agreements', 'Title catalogue and rights', 'Print and digital sales reports', 'Distributor contracts', 'Royalties and print costs']],
            ['name' => 'PRIVATE EQUITY', 'items' => ['Fund governing documents', 'Investor commitments', 'Portfolio valuations', 'Acquisition and exit pipeline', 'Distribution and borrowing restrictions']],
            ['name' => 'PHARMACEUTICALS', 'items' => ['Applicable FDA establishment and product authorizations', 'Distribution and manufacturing agreements', 'Batch expiry and recall records', 'Quality and storage reports', 'Product sales and inventory']],
            ['name' => 'PENSION FUNDS', 'items' => ['Governing and regulatory documents', 'Authority and restrictions on borrowing', 'Aggregate contribution and benefit schedules', 'Asset allocation and valuation', 'Actuarial and liquidity reports']],
            ['name' => 'ONLINE AUCTIONS', 'items' => ['Platform terms and seller agreements', 'Auction transaction reports', 'Commission and settlement records', 'Refund and dispute reports', 'Payment processor agreements']],
            ['name' => 'NEWSPAPER PUBLISHERS', 'items' => ['Circulation and subscription reports', 'Advertising contracts', 'Printing and distribution agreements', 'Newsprint inventory', 'Editorial and production costs']],
            ['name' => 'MUSIC', 'items' => ['Recording and publishing rights', 'Artist and licensing agreements', 'Royalty statements', 'Streaming and performance revenue', 'Production budgets']],
            ['name' => 'MOTION PICTURE & VIDEO', 'items' => ['Production and distribution contracts', 'Content rights and clearances', 'Project budgets and completion reports', 'Platform settlement statements', 'Receivable and royalty schedules']],
            ['name' => 'MANUFACTURING', 'items' => ['Plant permits where applicable', 'Machinery register', 'Production capacity and utilization', 'Raw material and finished goods inventory', 'Customer orders and production costs']],
            ['name' => 'LEGAL', 'items' => ['Professional credentials where applicable', 'Redacted engagement agreements', 'Aggregate retainer and billing reports', 'Work in progress', 'Receivables without privileged information']],
            ['name' => 'INVESTMENT BANKING', 'items' => ['Applicable regulatory authorization', 'Advisory and underwriting mandates', 'Deal pipeline and fee reports', 'Capital and liquidity reports', 'Counterparty exposure summary']],
            ['name' => 'INTERNET PUBLISHING', 'items' => ['Content rights and contributor agreements', 'Website traffic and subscription reports', 'Advertising and platform contracts', 'Hosting costs', 'Platform settlement statements']],
            ['name' => 'HEALTH CARE', 'items' => ['Applicable facility licenses', 'Professional accreditation where relevant', 'Aggregate patient and service volumes', 'Payer agreements and claims aging', 'Medical equipment register']],
            ['name' => 'GROCERY', 'items' => ['Store and warehouse leases', 'POS sales reports', 'Perishable inventory and expiry', 'Supplier credit terms', 'Shrinkage and spoilage reports']],
            ['name' => 'BEVERAGE & TOBACCO', 'items' => ['Applicable product and excise compliance records', 'Distribution contracts', 'Inventory and batch reports', 'Sales by product category', 'Tax and production cost schedules']],
            ['name' => 'FOOD', 'items' => ['Applicable food safety and sanitary permits', 'Raw material sourcing contracts', 'Production and sales reports', 'Expiry and quality records', 'Food cost and wastage reports']],
            ['name' => 'FINANCIAL SERVICES', 'items' => ['Applicable regulator registration', 'Service and customer agreements', 'Fee and portfolio reports', 'Funding and liquidity schedules', 'Compliance and risk reports']],
            ['name' => 'ENTERTAINMENT & LEISURE, EXECUTIVE SEARCH', 'items' => ['Applicable activity-specific permits', 'Venue or recruitment client contracts', 'Ticketing or placement revenue reports', 'Event or recruitment pipeline', 'Staffing and operating costs']],
            ['name' => 'ENERGY & UTILITY SUPPLIES', 'items' => ['Applicable operating authorizations', 'Utility supply and customer contracts', 'Equipment and inventory register', 'Delivery and consumption reports', 'Supplier and input cost schedules']],
            ['name' => 'ELECTRONICS', 'items' => ['Supplier and OEM agreements', 'Product inventory and serial records', 'Sales and order backlog', 'Warranty and returns', 'Quality and service costs']],
            ['name' => 'EDUCATION', 'items' => ['Applicable school or training authorizations', 'Enrollment and tuition reports', 'Facility leases', 'Faculty and payroll summary', 'Scholarship and tuition receivables']],
            ['name' => 'DEPARTMENT STORES', 'items' => ['Branch leases', 'Concession and supplier agreements', 'Department sales reports', 'Inventory aging and shrinkage', 'Seasonal operating costs']],
            ['name' => 'DEFENSE', 'items' => ['Applicable business and regulatory authorizations', 'Lawful customer contract summary', 'Compliance certification', 'Audited revenue by contract', 'Insurance and receivable schedule']],
            ['name' => 'COSMETICS', 'items' => ['Applicable FDA establishment and product notifications', 'Brand and distributor agreements', 'Batch and expiry inventory', 'Quality and recall records', 'Product sales and returns']],
            ['name' => 'CONSUMER PRODUCTS', 'items' => ['Brand and supplier agreements', 'SKU inventory and turnover', 'Retail channel contracts', 'Product quality and warranty reports', 'Sales and gross margin by product']],
            ['name' => 'CONSULTING', 'items' => ['Client engagement contracts', 'Project pipeline', 'Milestone billings', 'Consultant staffing and utilization', 'Client concentration and receivables']],
            ['name' => 'COMPUTER', 'items' => ['Hardware supplier and reseller agreements', 'Device inventory and serial records', 'Maintenance contracts', 'Sales and warranty reports', 'Vendor credit terms']],
            ['name' => 'CHEMICAL', 'items' => ['Applicable environmental and operating permits', 'Supplier and customer contracts', 'Inventory and quality records', 'Safety compliance certification', 'Production and disposal cost summaries']],
            ['name' => 'BROKERAGE', 'items' => ['Applicable broker authorization', 'Client and counterparty agreements', 'Commission reports', 'Settlement and receivable schedules', 'Capital and compliance reports']],
            ['name' => 'BROADCASTING', 'items' => ['Applicable broadcast authorizations', 'Station and transmission asset register', 'Advertising contracts', 'Audience reports', 'Programming and operating costs']],
            ['name' => 'BIOTECHNOLOGY', 'items' => ['Applicable research and establishment approvals', 'IP and collaboration agreements', 'Research milestones', 'Grant and funding commitments', 'Laboratory operating costs']],
            ['name' => 'BANKING', 'items' => ['Applicable BSP authorization', 'Audited regulatory financial reports', 'Loan portfolio and impairment summaries', 'Deposit and funding maturity profile', 'Capital and liquidity reports']],
            ['name' => 'AUTOMOTIVE', 'items' => ['Dealer and OEM agreements', 'Vehicle inventory and ownership records', 'Sales and service reports', 'Warranty obligations', 'Floor plan financing schedule']],
            ['name' => 'APPAREL & ACCESSORIES', 'items' => ['Brand and supplier contracts', 'SKU and seasonal inventory', 'Retail and wholesale sales reports', 'Production or sourcing orders', 'Returns and markdown reports']],
            ['name' => 'AIRLINE', 'items' => ['Applicable aviation operating authorizations', 'Aircraft ownership or lease schedule', 'Airport and handling agreements', 'Passenger and cargo revenue', 'Maintenance and insurance summaries']],
            ['name' => 'AGRICULTURE', 'items' => ['Land ownership or lease', 'Applicable farm permits', 'Production and harvest schedules', 'Offtake and buyer contracts', 'Input costs and yield history']],
            ['name' => 'AEROSPACE', 'items' => ['Applicable aviation or manufacturing approvals', 'Customer and supplier contracts', 'Asset and equipment register', 'Quality certification', 'Project backlog and revenue milestones']],
            ['name' => 'ADVERTISING', 'items' => ['Client insertion orders and campaign contracts', 'Media buying agreements', 'Campaign billing and collection reports', 'Project pipeline', 'Media spend and gross margin']],
            ['name' => 'ACCOUNTING', 'items' => ['Applicable professional credentials', 'Redacted client engagement agreements', 'Recurring retainer and billing reports', 'Staff utilization', 'Receivables and client concentration']],
        ];
    }
}
