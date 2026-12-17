# Approver Override Test Evidence

`Milestone1ControlsTest` verifies:

1. A CEO can record a specific missing requirement and a reason of at least 20 characters.
2. A CRO receives HTTP 403 when attempting to create an override.
3. AML/sanctions requirements are rejected as non-overridable.
4. A pending override can be consumed only by its exact workflow instance, current step and transition.
5. Consumption is recorded with actor and timestamp and cannot be replayed.
6. Direct model mutation of approval evidence raises an immutability exception.
