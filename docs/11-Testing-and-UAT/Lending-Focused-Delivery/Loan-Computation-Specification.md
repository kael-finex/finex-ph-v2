# Loan Computation Specification

`LoanComputationService` is authoritative for the synthetic `finex-addon-v1` policy. It uses Brick\Math decimal arithmetic, half-up centavo rounding and Asia/Manila dates. The official demonstration cadence is semi-monthly on the 10th/25th, while legacy valid first-payment dates remain accepted until Accounting approves a stricter first-payment policy. It keeps the contractual schedule separate from accounting policy decisions and persists the policy version with each saved calculation.

The official Gelmar example is: PHP 2,000,000 principal; 3.5% monthly add-on rate; six-month term; 27 November 2026 loan date; 10 January 2027 first payment; semi-monthly 10th/25th schedule. It produces 12 payments, 44 days before first payment, 29 extra days, PHP 35,000 regular interest per installment, PHP 67,666.67 first-period extra interest, PHP 487,666.67 total interest, PHP 100,000 processing, PHP 8,630.14 DST, PHP 11,369.86 insurance, PHP 1,880,000 net proceeds and PHP 2,487,666.67 total repayment.

The first installment is PHP 269,333.34, installments 2–11 are PHP 201,666.67, and the final installment is PHP 201,666.63. The generated schedule is retained in `Generated-Repayment-Schedule.csv` and asserted by `OfficialLoanComputationRegressionTest`.

Late penalties, cheque-extension charges, early-payoff fees, minus-15-day treatment and first-payment selection remain stored policy inputs only; they are not automatically assessed without stakeholder approval.
