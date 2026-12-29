:navigation-title: Data transfer objects

..  include:: /Includes.rst.txt
..  index:: pair: Extbase; Data transfer object (DTO)
..  _extbase-domain-dto:
..  _extbase-dto:

======================================
Data transfer objects (DTO) in Extbase
======================================

..  Ported from old docs: Extbase/Reference/Domain/Model/DataObjects/Index.rst
    (whole page). Old anchor: extbase-dto.

..  todo::
    Needs review: This page was ported verbatim from the old Extbase
    documentation and needs updating to the rewrite conventions (Conference
    domain, self-contained headlines).

A data transfer object (DTO) is a special kind of model used to transport
data between the business logic and the (Fluid) view but is not persisted
to the database.

Data objects can be validated and passed as parameters to controller actions,
just like persistable models.

A data object is defined by its values and cannot be referenced by an ID.

Forms are commonly bound to data objects. In multi-step forms, you can use
multiple data objects with distinct validation rules for each step.

..  seealso::
    *   `Data Transfer Objects (DTO) as a software design principle <https://docs.typo3.org/permalink/t3coreapi:concept-dto>`_
    *   `usetypo3.com: Data Transfer Objects in Extbase <https://usetypo3.com/dtos-in-extbase/>`_

..  _extbase-domain-dto-example:
..  _extbase-dto-example-dto:

Example: a BMI calculator without storage
=========================================

The body mass index (BMI) calculator in this example contains a form where users can
enter their height (in meters) and weight, and then calculate their BMI.
The measurements need to be validated but do not have to be stored in the database.

We define an object to contain and transport the measurements required for our
calculation:

..  literalinclude:: /_Examples/my_extension_dto/Classes/Domain/Model/Dto/MeasurementsDto.php
    :caption: EXT:my_extension_dto/Classes/Domain/Model/Dto/MeasurementsDto.php
    :visible-lines: 9-10, 16, 23-39, 63

Extbase passes each submitted value to the constructor parameter of the same
name. If there is no such parameter, Extbase calls the setter method instead.
A property that has neither cannot be mapped, even if it is :php:`public`.

Give every constructor parameter a default value. Extbase uses it when a
submitted value cannot be converted, for example when a user enters text
instead of a number. Without a default value, the request ends with an
exception instead of a validation error.

..  seealso::
    You can find the complete example extension on GitHub:
    https://github.com/TYPO3-Documentation/TYPO3CMS-Reference-CoreApi/tree/main/Documentation/_Examples/my_extension_dto

..  _extbase-domain-dto-usage:
..  _extbase-dto-example-dto-usage:

Using a DTO in the controller
=============================

You can use the DTO to pass default data to the form and to receive the form
input:

..  literalinclude:: /_Examples/my_extension_dto/Classes/Controller/CalculatorController.php
    :caption: EXT:my_extension_dto/Classes/Controller/CalculatorController.php
    :visible-lines: 23-37, 42-43

The form binds its fields to the DTO. The name of the form is the name of the
action parameter that receives the DTO:

..  literalinclude:: /_Examples/my_extension_dto/Resources/Private/Templates/Calculator/Form.fluid.html
    :caption: EXT:my_extension_dto/Resources/Private/Templates/Calculator/Form.fluid.html

The DTO can also be used to transfer data to and from the business logic.

..  _extbase-domain-dto-validation:
..  _extbase-dto-example-dto-validation:

DTO and validation
==================

All Extbase validators can be applied to a DTO as well as to an entity model.
The same `#[Validate(...)]` attribute can be used:

..  literalinclude:: /_Examples/my_extension_dto/Classes/Domain/Model/Dto/MeasurementsDto.php
    :caption: EXT:my_extension_dto/Classes/Domain/Model/Dto/MeasurementsDto.php
    :visible-lines: 9-29
    :emphasize-lines: 12-15, 19-22

When an object is passed as an input parameter to a controller action that contains
invalid data (for example, a height given in centimeters and therefore larger than 2.5),
the `Error action <https://docs.typo3.org/permalink/t3coreapi:extbase-controller-action-error>`_
is called. If you have not overridden or changed the error action, it will display
a flash message and attempt to return the user to the previous action.

You can override the default (and sometimes cryptic) error message by implementing
the following method in your controller:

..  literalinclude:: /_Examples/my_extension_dto/Classes/Controller/CalculatorController.php
    :caption: EXT:my_extension_dto/Classes/Controller/CalculatorController.php
    :visible-lines: 45-49

It is also possible to override the default error action `errorAction()`.

..  _extbase-domain-dto-to-model:
..  _extbase-dto-example-dto-domain-model:

Converting DTOs to domain models
================================

In order to be persisted to the database a DTO has to be transferred into a
domain model.

This can be achieved by implementing a :php:`static` method converting the
DTO into a domain model:

To stay in our example above, let us assume we want to save the measurement
input of our users into the database in order to use it for statistical
purposes.

To avoid storing a float we will convert the height into centimeters. Round the
result: a cast to :php:`int` cuts off the decimals and turns 1.15 meters into
114 centimeters.

As the static method is located in the same class it can access the protected
properties of the model directly.

..  literalinclude:: /_Examples/my_extension_dto/Classes/Domain/Model/Measurements.php
    :caption: EXT:my_extension_dto/Classes/Domain/Model/Measurements.php

You can now transfer your data object into a model entity that can be saved into
the database:

..  literalinclude:: /_Examples/my_extension_dto/Classes/Controller/CalculatorController.php
    :caption: EXT:my_extension_dto/Classes/Controller/CalculatorController.php
    :visible-lines: 31-43
    :emphasize-lines: 38-40

..  _extbase-domain-dto-session:
..  _extbase-dto-example-dto-session:

Storing DTOs in the user session
================================

DTOs are volatile by nature. The moment you leave the controller action they are
gone.

Let us assume we want to remember the measurements of the user as long as they
don't close their browser window.

We can now store the DTO into the user session (see
`Session data <https://docs.typo3.org/permalink/t3coreapi:session-data>`_)
even if no frontend user is logged in.

In order to store the DTO into the session we need to serialize it, turn it
into a string. In order to load the DTO from the session we need to deserialize
it, turn it from a string back into a DTO.

..  literalinclude:: /_Examples/my_extension_dto/Classes/Domain/Model/Dto/MeasurementsDto.php
    :caption: EXT:my_extension_dto/Classes/Domain/Model/Dto/MeasurementsDto.php
    :visible-lines: 41-62

We can now load the measurement from the session and store changes there. In
order to have the functionality encapsulated we implement a service for it:

..  literalinclude:: /_Examples/my_extension_dto/Classes/Service/UserSessionService.php
    :caption: EXT:my_extension_dto/Classes/Service/UserSessionService.php

We can then inject the service into our controller and load and store the
session data there:

..  literalinclude:: /_Examples/my_extension_dto/Classes/Controller/CalculatorController.php
    :caption: EXT:my_extension_dto/Classes/Controller/CalculatorController.php
    :visible-lines: 17-43
    :emphasize-lines: 25-26, 41

Register every action that uses the session as non-cacheable. Otherwise TYPO3
caches the page with the measurements of one user and shows them to others:

..  literalinclude:: /_Examples/my_extension_dto/ext_localconf.php
    :caption: EXT:my_extension_dto/ext_localconf.php
    :emphasize-lines: 16-19

..  _extbase-domain-dto-demand:
..  _extbase-dto-example-dto-demand:

Using DTOs as demand objects
============================

DTOs can also be used to handle instructional data. Let us assume we want
to display the measurements of previous users in a table. This table can be
sorted by weight or height and it can be filtered by different criteria.

We can use a DTO to transfer the current settings for the table and use this
DTO for filtering and sorting in the repository.
