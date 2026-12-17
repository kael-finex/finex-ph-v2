# Official Term-Sheet Regression Evidence

The official synthetic example is encoded in `OfficialLoanComputationRegressionTest` and uses Brick\Math centavo arithmetic.

| Measure | Expected |
|---|---:|
| Principal | PHP 2,000,000.00 |
| Payments | 12 |
| Days before first payment | 44 |
| Extra-days interest | PHP 67,666.67 |
| Regular interest per installment | PHP 35,000.00 |
| Total interest | PHP 487,666.67 |
| Processing fee | PHP 100,000.00 |
| DST | PHP 8,630.14 |
| Insurance | PHP 11,369.86 |
| Net proceeds | PHP 1,880,000.00 |
| Total repayment | PHP 2,487,666.67 |

The first installment is PHP 269,333.34; installments 2–11 are PHP 201,666.67; the final installment is PHP 201,666.63. The policy version `finex-addon-v1` is persisted with the calculation.
