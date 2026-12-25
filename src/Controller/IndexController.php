<?php
namespace PersistentIdentifiers\Controller;

use PersistentIdentifiers\Form\ConfigForm;
use PersistentIdentifiers\Form\EZIDForm;
use PersistentIdentifiers\Form\DataCiteForm;
use PersistentIdentifiers\Form\LocalARKForm;
use PersistentIdentifiers\Form\PIDEditForm;
use PersistentIdentifiers\PIDSelector\LocalARK;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Laminas\View\Model\ViewModel;
use Omeka\Api\Exception as ApiException;
use Omeka\Settings\Settings;
use Omeka\Stdlib\Message;

class IndexController extends AbstractActionController
{
    /**
     * @var Settings
     */
    protected $settings;

    /**
     * @var ServiceLocatorInterface
     */
    protected $services;

    protected $api;

    public function __construct(Settings $settings, ServiceLocatorInterface $services)
    {
        $this->settings = $settings;
        $this->services = $services;
        $this->api = $this->services->get('Omeka\ApiManager');
    }

    public function indexAction()
    {
        $view = new ViewModel;
        $form = $this->getForm(ConfigForm::class);
        $ezidForm = $this->getForm(EZIDForm::class);
        $dataciteForm = $this->getForm(DataCiteForm::class);
        $localArkForm = $this->getForm(LocalARKForm::class);

        $form->setData([
            // Get/set main settings
            'pid_service' => $this->settings->get('pid_service') ?: 'none',
            'pid_assign_all' => $this->settings->get('pid_assign_all'),
            'existing_pid_fields' => $this->settings->get('existing_pid_fields'),
            'pid_store_property' => $this->settings->get('pid_store_property'),
        ]);

        // Get/set ezid settings
        $ezidData['ezid-configuration']['ezid_shoulder'] = $this->settings->get('ezid_shoulder');
        $ezidData['ezid-configuration']['ezid_username'] = $this->settings->get('ezid_username');
        $ezidData['ezid-configuration']['ezid_password'] = $this->settings->get('ezid_password');

        $ezidForm->setData($ezidData);

        // Get/set datacite settings
        $dataciteData['datacite-configuration']['datacite_prefix'] = $this->settings->get('datacite_prefix');
        $dataciteData['datacite-configuration']['datacite_username'] = $this->settings->get('datacite_username');
        $dataciteData['datacite-configuration']['datacite_password'] = $this->settings->get('datacite_password');
        $dataciteData['datacite-required-metadata']['datacite_title_property'] = $this->settings->get('datacite_title_property');
        $dataciteData['datacite-required-metadata']['datacite_creators_property'] = $this->settings->get('datacite_creators_property');
        $dataciteData['datacite-required-metadata']['datacite_publisher_property'] = $this->settings->get('datacite_publisher_property');
        $dataciteData['datacite-required-metadata']['datacite_publicationYear_property'] = $this->settings->get('datacite_publicationYear_property');
        $dataciteData['datacite-required-metadata']['datacite_resourceTypeGeneral_property'] = $this->settings->get('datacite_resourceTypeGeneral_property');
        $dataciteData['datacite-optional-metadata']['datacite_subject_property'] = $this->settings->get('datacite_subject_property');
        $dataciteData['datacite-optional-metadata']['datacite_description_property'] = $this->settings->get('datacite_description_property');
        $dataciteData['datacite-optional-metadata']['datacite_language_property'] = $this->settings->get('datacite_language_property');
        $dataciteData['datacite-optional-metadata']['datacite_version_property'] = $this->settings->get('datacite_version_property');
        $dataciteData['datacite-optional-metadata']['datacite_rights_property'] = $this->settings->get('datacite_rights_property');
        $dataciteData['datacite-optional-metadata']['datacite_size_property'] = $this->settings->get('datacite_size_property');
        $dataciteData['datacite-optional-metadata']['datacite_format_property'] = $this->settings->get('datacite_format_property');

        $dataciteForm->setData($dataciteData);

        // Get/set local ARK settings
        $localArkData['local-ark-configuration']['local_ark_naan'] = $this->settings->get('local_ark_naan');
        $localArkData['local-ark-configuration']['local_ark_shoulder'] = $this->settings->get('local_ark_shoulder');

        $localArkForm->setData($localArkData);

        $view->setVariable('form', $form);
        $view->setVariable('ezidForm', $ezidForm);
        $view->setVariable('dataciteForm', $dataciteForm);
        $view->setVariable('localArkForm', $localArkForm);

        if ($this->getRequest()->isPost()) {
            $postData = $this->params()->fromPost();
            $form->setData($postData);
            if (!$form->isValid()) {
                $this->messenger()->addFormErrors($form);
                return $view;
            }

            $formData = $form->getData();
            $selectedService = $formData['pid_service'] ?: 'none';

            $serviceValid = true;
            if ($selectedService === 'ezid') {
                $ezidForm->setData($postData);
                if ($ezidForm->isValid()) {
                    $ezidFormData = $ezidForm->getData();
                    $this->settings->set('ezid_shoulder', $ezidFormData['ezid-configuration']['ezid_shoulder']);
                    $this->settings->set('ezid_username', $ezidFormData['ezid-configuration']['ezid_username']);
                    $this->settings->set('ezid_password', $ezidFormData['ezid-configuration']['ezid_password']);
                } else {
                    $serviceValid = false;
                    $this->messenger()->addFormErrors($ezidForm);
                }
            } elseif ($selectedService === 'datacite') {
                $dataciteForm->setData($postData);
                if ($dataciteForm->isValid()) {
                    $dataciteFormData = $dataciteForm->getData();
                    $this->settings->set('datacite_prefix', $dataciteFormData['datacite-configuration']['datacite_prefix']);
                    $this->settings->set('datacite_username', $dataciteFormData['datacite-configuration']['datacite_username']);
                    $this->settings->set('datacite_password', $dataciteFormData['datacite-configuration']['datacite_password']);
                    $this->settings->set('datacite_title_property', $dataciteFormData['datacite-required-metadata']['datacite_title_property']);
                    $this->settings->set('datacite_creators_property', $dataciteFormData['datacite-required-metadata']['datacite_creators_property']);
                    $this->settings->set('datacite_publisher_property', $dataciteFormData['datacite-required-metadata']['datacite_publisher_property']);
                    $this->settings->set('datacite_publicationYear_property', $dataciteFormData['datacite-required-metadata']['datacite_publicationYear_property']);
                    $this->settings->set('datacite_resourceTypeGeneral_property', $dataciteFormData['datacite-required-metadata']['datacite_resourceTypeGeneral_property']);
                    $this->settings->set('datacite_subject_property', $dataciteFormData['datacite-optional-metadata']['datacite_subject_property']);
                    $this->settings->set('datacite_description_property', $dataciteFormData['datacite-optional-metadata']['datacite_description_property']);
                    $this->settings->set('datacite_language_property', $dataciteFormData['datacite-optional-metadata']['datacite_language_property']);
                    $this->settings->set('datacite_version_property', $dataciteFormData['datacite-optional-metadata']['datacite_version_property']);
                    $this->settings->set('datacite_rights_property', $dataciteFormData['datacite-optional-metadata']['datacite_rights_property']);
                    $this->settings->set('datacite_size_property', $dataciteFormData['datacite-optional-metadata']['datacite_size_property']);
                    $this->settings->set('datacite_format_property', $dataciteFormData['datacite-optional-metadata']['datacite_format_property']);
                } else {
                    $serviceValid = false;
                    $this->messenger()->addFormErrors($dataciteForm);
                }
            } elseif ($selectedService === 'localark') {
                $localArkForm->setData($postData);
                if ($localArkForm->isValid()) {
                    $localArkFormData = $localArkForm->getData();
                    // Set local ARK settings, keeping only digits from the NAAN
                    $naan = preg_replace('/\D/', '', $localArkFormData['local-ark-configuration']['local_ark_naan']);
                    $this->settings->set('local_ark_naan', $naan);
                    $localArkForm->get('local-ark-configuration')
                                 ->get('local_ark_naan')
                                 ->setValue($naan);
                    $this->settings->set('local_ark_shoulder', $localArkFormData['local-ark-configuration']['local_ark_shoulder']);

                    // If shoulder was left blank, instantiate LocalARK to trigger
                    // auto-generation and persist it, then show the result in the form
                    if (empty($localArkFormData['local-ark-configuration']['local_ark_shoulder'])) {
                        $pidSelector = $this->services->get('PersistentIdentifiers\PIDSelectorManager');
                        $pidSelector->get('localark');
                        $localArkForm->get('local-ark-configuration')
                                     ->get('local_ark_shoulder')
                                     ->setValue($this->settings->get('local_ark_shoulder'));
                    }
                } else {
                    $serviceValid = false;
                    $this->messenger()->addFormErrors($localArkForm);
                }
            }

            if ($serviceValid) {
                $this->settings->set('pid_service', $selectedService === 'none' ? '' : $selectedService);
                $this->settings->set('pid_assign_all', $formData['pid_assign_all']);
                $this->settings->set('existing_pid_fields', $formData['existing_pid_fields']);
                $this->settings->set('pid_store_property', $formData['pid_store_property']);
                $this->messenger()->addSuccess('Configuration and password updated');
            }
        }

        return $view;
    }

    // Mint and/or remove PID (called via Ajax from pid-form)
    public function pidEditAction()
    {
        $response = $this->getResponse();
        if (!$this->getRequest()->isPost()) {
            return $response->setStatusCode(405);
        }

        // Reject requests without a valid CSRF token before contacting the PID service.
        $form = $this->getForm(PIDEditForm::class);
        $form->setData($this->params()->fromPost());
        if (!$form->isValid()) {
            return $response->setStatusCode(403);
        }

        // Only users who may update the item may mint or remove its PID.
        $itemID = $this->params()->fromPost('itemID');
        try {
            $item = $this->api()->read('items', $itemID)->getContent();
        } catch (ApiException\ExceptionInterface $e) {
            return $response->setStatusCode(404);
        }
        if (!$item->userIsAllowed('update')) {
            return $response->setStatusCode(403);
        }

        $pidSelector = $this->services->get('PersistentIdentifiers\PIDSelectorManager');
        $pidSelectedService = $this->settings->get('pid_service');
        if (empty($pidSelectedService) || $pidSelectedService === 'none' || !$pidSelector->has($pidSelectedService)) {
            return $response->setStatusCode(400);
        }
        $pidService = $pidSelector->get($pidSelectedService);

        if ($this->params()->fromPost('toRemovePID')) {
            // Remove the PID stored for this item, not one supplied by the client.
            $PIDcontent = $this->api->search('pid_items', ['item_id' => $item->id()])->getContent();
            if (empty($PIDcontent)) {
                return $response;
            }
            $deletedPID = $this->removePID($pidService, $PIDcontent[0]->getPID(), $item->id());
            return $response->setContent($deletedPID);
        } else {
            // Mint and store new PID targeting this item's API URL.
            $mintedPID = $this->mintPID($pidService, $item->apiUrl(), $item->id());
            return $response->setContent($mintedPID);
        }
    }

    public function itemLandingPageAction()
    {
        $view = new ViewModel;

        // Retrieve PID for display on item page
        $PIDresponse = $this->api()->search('pid_items', ['item_id' => $this->params('id')]);
        $PIDcontent = $PIDresponse->getContent();
        if (!empty($PIDcontent)) {
            $PIDrecord = $PIDcontent[0];
            $pid = $PIDrecord->getPID();
            $view->setVariable('pid', $pid);
            // Verify check digit if the stored PID is an ARK
            if (strpos($pid, 'ark:/') === 0 && !LocalARK::verifyArk($pid)) {
                $view->setVariable('invalidARK', $pid);
                return $view;
            }
        }

        // Display 'tombstone' message if item not found
        try {
            $response = $this->api()->read('items', $this->params('id'));
        } catch (ApiException\NotFoundException $e) {
            $view->setVariable('missingID', $this->params('id'));
            return $view;
        }

        $item = $response->getContent();
        $view->setVariable('item', $item);

        return $view;
    }

    public function arkLandingPageAction()
    {
        $view = new ViewModel;
        $view->setTemplate('persistent-identifiers/index/item-landing-page');

        $naan = $this->params('naan');
        $identifier = $this->params('identifier');
        $ark = 'ark:/' . $naan . '/' . $identifier;

        // Verify check digit for ARKs (EZID and Local ARK)
        if (!LocalARK::verifyArk($ark)) {
            $view->setVariable('invalidARK', $ark);
            return $view;
        }

        // Look up item by stored PID value
        $PIDresponse = $this->api()->search('pid_items', ['pid' => $ark]);
        $PIDcontent = $PIDresponse->getContent();
        if (empty($PIDcontent)) {
            $view->setVariable('missingID', $ark);
            return $view;
        }

        $itemID = $PIDcontent[0]->item()->id();

        try {
            $response = $this->api()->read('items', $itemID);
        } catch (ApiException\NotFoundException $e) {
            $view->setVariable('pid', $ark);
            $view->setVariable('missingID', $ark);
            return $view;
        }

        $view->setVariable('pid', $ark);
        $view->setVariable('item', $response->getContent());
        return $view;
    }

    // Mint (create) PID via PID Service API and store in DB
    public function mintPID($pidService, $pidTarget, $itemID)
    {
        $itemRepresentation = null;
        if ($itemID) {
            $response = $this->api()->read('items', $itemID);
            $itemRepresentation = $response->getContent();
        }

        // If PIDs in existing fields, attempt to extract
        if ($itemRepresentation && $this->settings->get('existing_pid_fields')) {
            $existingFields = $this->settings->get('existing_pid_fields');
            $existingPID = $pidService->extract($existingFields, $itemRepresentation);
            if ($existingPID) {
                // Attempt to update PID service with Omeka resource URI
                $addPID = $pidService->update($existingPID, $pidTarget, $itemRepresentation);
            } elseif (empty($extractOnly)) {
                // If no existing PID found and PID element checked, mint new PID
                $addPID = $pidService->mint($pidTarget, $itemRepresentation);
            }
        } else {
            // Mint new PID
            $addPID = $pidService->mint($pidTarget, $itemRepresentation);
        }
        if (empty($addPID)) {
            return null;
        } else {
            // Save to DB
            $this->storePID($addPID, $itemID);
            if ($this->settings->get('pid_store_property')) {
                $this->storePIDInMetadata($addPID, $itemID);
            }
            return $addPID;
        }
    }

    // Attempt to remove PID/target URI from PID Service and delete from DB
    public function removePID($pidService, $toRemovePID, $itemID)
    {
        $deletedPID = $pidService->delete($toRemovePID);

        // Delete from DB
        $this->deletePID($itemID);
        $this->messenger()->addSuccess('PID removed');
        return 'success';
    }

    // Add PID to Omeka database
    public function storePID($pid, $itemID)
    {
        $json = [
            'o:item' => ['o:id' => $itemID],
            'pid' => $pid,
        ];

        // See if PID record already exists
        $response = $this->api->search('pid_items', ['item_id' => $itemID]);
        $content = $response->getContent();
        if (empty($content)) {
            // Create new PID record in DB
            $response = $this->api->create('pid_items', $json);
        } else {
            // Update PID record in DB
            $PIDrecord = $content[0];
            $response = $this->api->update('pid_items', $PIDrecord->id(), $json);
        }
    }

    // Write PID to a metadata property on the item, if configured
    public function storePIDInMetadata($pid, $itemID)
    {
        $storeProperty = $this->settings->get('pid_store_property');

        [$prefix, $localName] = explode(':', $storeProperty, 2);
        $vocabs = $this->api->search('vocabularies', ['prefix' => $prefix])->getContent();
        if (empty($vocabs)) {
            return;
        }
        $properties = $this->api->search('properties', [
            'vocabulary_id' => $vocabs[0]->id(),
            'local_name' => $localName,
        ])->getContent();
        if (empty($properties)) {
            return;
        }

        $this->api->update('items', $itemID, [
            $storeProperty => [[
                'type' => 'literal',
                'property_id' => $properties[0]->id(),
                '@value' => $pid,
            ]],
        ], [], ['isPartial' => true, 'collectionAction' => 'append']);
    }

    // Delete PID from Omeka database
    public function deletePID($itemID)
    {
        // Ensure PID record already exists
        $response = $this->api->search('pid_items', ['item_id' => $itemID]);
        $content = $response->getContent();
        if (empty($content)) {
            return 'No PID record found in database!';
        } else {
            // Delete PID record in DB
            $PIDrecord = $content[0];
            $this->api->delete('pid_items', $PIDrecord->id());
        }
    }
}
