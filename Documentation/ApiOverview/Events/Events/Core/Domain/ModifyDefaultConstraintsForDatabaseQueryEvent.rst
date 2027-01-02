..  include:: /Includes.rst.txt
..  index:: Events; ModifyDefaultConstraintsForDatabaseQueryEvent
..  _ModifyDefaultConstraintsForDatabaseQueryEvent:

===============================================
`ModifyDefaultConstraintsForDatabaseQueryEvent`
===============================================

Use the PSR-14 event
:php:`\TYPO3\CMS\Core\Domain\Event\ModifyDefaultConstraintsForDatabaseQueryEvent`
to add, change, or remove the default constraints of database queries for a
table.

These constraints filter out disabled or scheduled records, for example. They
come from the method :php:`getDefaultConstraints()` of the class
:php:`\TYPO3\CMS\Core\Domain\Repository\PageRepository`.

The event contains a list of :php:`CompositeExpression` objects, allowing
to modify them via the :php:`getConstraints()` and
:php:`setConstraints(array $constraints)` methods.

..  _modify-default-constraints-for-database-query-event-example:

Example: Restrict queries using a custom `enablecolumns` entry
==============================================================

The following example adds an additional restriction based on a custom TCA
`enablecolumns` entry. Assume a table stores a "purchased amount" range
per record (`purchased_amount_from` / `purchased_amount_to`), and
only records whose range contains the current customer's purchased amount
should be selected — for every query TYPO3 builds for that table, without
having to repeat the condition manually.

Declare the custom `enablecolumns` entry in the table's TCA:

..  literalinclude:: _ModifyDefaultConstraintsForDatabaseQueryEvent/_tca.php
    :caption: EXT:my_extension/Configuration/TCA/tx_myextension_domain_model_product.php

Add a listener that turns this into a query constraint whenever the event
fires for that table:

..  literalinclude:: _ModifyDefaultConstraintsForDatabaseQueryEvent/_PurchasedAmountRestrictionListener.php
    :caption: EXT:my_extension/Classes/EventListener/PurchasedAmountRestrictionListener.php

..  _modify-default-constraints-for-database-query-event-api:

API
===

..  typo3:api-class:: \TYPO3\CMS\Core\Domain\Event\ModifyDefaultConstraintsForDatabaseQueryEvent
