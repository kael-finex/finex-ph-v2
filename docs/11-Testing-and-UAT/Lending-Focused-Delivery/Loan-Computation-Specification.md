# Loan Computation Specification

The existing `LoanComputationService` remains authoritative for the demonstration policy: fixed-centavo arithmetic, add-on interest, semi-monthly 10th/25th dates, first-period extra-days interest, final principal rounding, processing fee, DST and insurance deductions. The Gelmar example remains covered by the existing exact-centavo regression test.

Late penalties, cheque-extension charges and early-payoff fees remain stored policy inputs only; they are not automatically assessed without stakeholder approval.
