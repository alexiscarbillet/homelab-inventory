<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Datum;
use App\Entity\Item;
use App\Entity\Loan;
use App\Entity\Template;
use App\Entity\User;
use App\Form\DataTransformer\JsonToItemTransformer;
use App\Form\Type\Entity\ItemType;
use App\Form\Type\Entity\LoanType;
use App\Form\Type\Model\ScrapingItemType;
use App\Model\Search\Search;
use App\Model\ScrapingItem;
use App\Repository\ChoiceListRepository;
use App\Repository\CollectionRepository;
use App\Repository\ItemRepository;
use App\Repository\TagRepository;
use App\Security\Identity\CertificateAuthenticator;
use App\Service\ItemNameGuesser;
use App\Service\ReceiptStorage;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class ItemController extends AbstractController
{
    #[Route(path: '/items', name: 'app_item_index', methods: ['GET'])]
    public function index(ItemRepository $itemRepository): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $search = new Search();
        $search->setDisplayMode($user->getSearchResultsDisplayMode());

        return $this->render('App/Item/index.html.twig', [
            'items' => $itemRepository->findForSearch($search),
            'displayMode' => $search->getDisplayMode(),
            'displayConfiguration' => $user->getItemsDisplayConfiguration(),
        ]);
    }

    #[Route(path: '/items/add', name: 'app_item_add', methods: ['GET', 'POST'])]
    public function add(
        Request $request,
        CollectionRepository $collectionRepository,
        ChoiceListRepository $choiceListRepository,
        TagRepository $tagRepository,
        TranslatorInterface $translator,
        ItemNameGuesser $itemNameGuesser,
        ManagerRegistry $managerRegistry,
        ReceiptStorage $receiptStorage
    ): Response {
        $collection = null;
        if ($request->query->has('collection')) {
            $collection = $collectionRepository->find($request->query->get('collection'));
        }

        if ($collection === null) {
            throw $this->createNotFoundException();
        }

        $item = new Item();
        $item
            ->setCollection($collection)
            ->setVisibility($collection->getVisibility())
        ;

        $template = $collection->getItemsDefaultTemplate();
        if ($template instanceof Template) {
            foreach ($template->getFields() as $field) {
                $item->addData((new Datum())
                    ->setLabel($field->getName())
                    ->setType($field->getType())
                    ->setPosition($field->getPosition())
                    ->setChoiceList($field->getChoiceList())
                    ->setVisibility($field->getVisibility())
                );
            }
        }

        // Preload tags shared by all items in that collection
        $suggestedNames = [];
        if ($request->isMethod('GET')) {
            $item->setTags(new ArrayCollection($tagRepository->findRelatedToCollection($collection)));
            $suggestedNames = $itemNameGuesser->guess($item);
        }

        $form = $this->createForm(ItemType::class, $item);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $managerRegistry->getManager()->persist($item);
            $this->saveReceipt($item, $receiptStorage, $managerRegistry);

            $this->addFlash('notice', $translator->trans('message.item_added', ['item' => $item->getName()]));

            if ($request->request->has('save_and_add_another')) {
                return $this->redirectToRoute('app_item_add', ['collection' => $item->getCollection()->getId()]);
            }

            return $this->redirectToRoute('app_collection_show', ['id' => $item->getCollection()->getId()]);
        }

        return $this->render('App/Item/add.html.twig', [
            'form' => $form,
            'scrapingForm' => $this->createForm(ScrapingItemType::class, new ScrapingItem()),
            'item' => $item,
            'collection' => $collection,
            'suggestedNames' => $suggestedNames,
            'choiceLists' => $choiceListRepository->findAll(),
        ]);
    }

    #[Route(path: '/items/{id}', name: 'app_item_show', methods: ['GET'])]
    #[Route(path: '/user/{username}/items/{id}', name: 'app_shared_item_show', methods: ['GET'])]
    public function show(
        #[MapEntity(expr: 'repository.findById(id)')] Item $item,
        ItemRepository $itemRepository
    ): Response {
        $nextAndPrevious = $itemRepository->findNextAndPrevious($item, $item->getCollection());

        return $this->render('App/Item/show.html.twig', [
            'item' => $item,
            'previousItem' => $nextAndPrevious['previous'],
            'nextItem' => $nextAndPrevious['next'],
        ]);
    }

    #[Route(path: '/items/{id}/edit', name: 'app_item_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        #[MapEntity(expr: 'repository.findById(id)')] Item $item,
        TranslatorInterface $translator,
        ManagerRegistry $managerRegistry,
        ChoiceListRepository $choiceListRepository,
        ReceiptStorage $receiptStorage
    ): Response {
        $form = $this->createForm(ItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->saveReceipt($item, $receiptStorage, $managerRegistry);
            $this->addFlash('notice', $translator->trans('message.item_edited', ['item' => $item->getName()]));

            return $this->redirectToRoute('app_item_show', ['id' => $item->getId()]);
        }

        return $this->render('App/Item/edit.html.twig', [
            'form' => $form,
            'scrapingForm' => $this->createForm(ScrapingItemType::class, new ScrapingItem(true)),
            'item' => $item,
            'collection' => $item->getCollection(),
            'choiceLists' => $choiceListRepository->findAll(),
        ]);
    }

    #[Route(path: '/items/{id}/delete', name: 'app_item_delete', methods: ['POST'])]
    public function delete(Request $request, Item $item, TranslatorInterface $translator, ManagerRegistry $managerRegistry): Response
    {
        $collection = $item->getCollection();

        $form = $this->createDeleteForm('app_item_delete', $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $managerRegistry->getManager()->remove($item);
            $managerRegistry->getManager()->flush();
            $this->addFlash('notice', $translator->trans('message.item_deleted', ['item' => $item->getName()]));
        }

        return $this->redirectToRoute('app_collection_show', ['id' => $collection->getId()]);
    }

    #[Route(path: '/items/{id}/loan', name: 'app_item_loan', methods: ['GET', 'POST'])]
    public function loan(Request $request, Item $item, TranslatorInterface $translator, ManagerRegistry $managerRegistry): Response
    {
        $this->denyAccessUnlessFeaturesEnabled(['loans']);

        $loan = new Loan();
        $loan->setItem($item);

        $form = $this->createForm(LoanType::class, $loan);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $managerRegistry->getManager()->persist($loan);
            $managerRegistry->getManager()->flush();

            $this->addFlash('notice', $translator->trans('message.loan', ['item' => $item->getName()]));

            return $this->redirectToRoute('app_item_show', ['id' => $item->getId()]);
        }

        return $this->render('App/Loan/loan.html.twig', [
            'item' => $item,
            'form' => $form,
        ]);
    }

    #[Route(path: '/items/autocomplete/{search}', name: 'app_item_autocomplete', methods: ['GET'])]
    public function autocomplete(string $search, ItemRepository $itemRepository, JsonToItemTransformer $jsonToItemTransformer): JsonResponse
    {
        return new JsonResponse($jsonToItemTransformer->transform($itemRepository->findLike($search)), json: true);
    }

    #[Route(path: '/items/{id}/receipt', name: 'app_item_receipt', methods: ['GET'])]
    public function receipt(
        #[MapEntity(expr: 'repository.findById(id)')] Item $item,
        ReceiptStorage $receiptStorage
    ): BinaryFileResponse {
        // Members browse the owner's catalog as the owner's account (CertificateAuthenticator), so the
        // ownership check below would let them through: receipts stay with the admin.
        if ($this->isGranted(CertificateAuthenticator::ROLE_READONLY)) {
            throw $this->createAccessDeniedException();
        }

        $user = $this->getUser();
        $ownerId = $user instanceof User ? $user->getId() : null;
        if ($ownerId === null || $item->getOwner()?->getId() !== $ownerId) {
            throw $this->createAccessDeniedException();
        }

        $filename = $item->getReceiptFilename();
        if ($filename === null) {
            throw $this->createNotFoundException();
        }

        $path = $receiptStorage->findPath($ownerId, $filename);
        if ($path === null) {
            throw $this->createNotFoundException();
        }

        $response = new BinaryFileResponse($path);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'receipt.' . pathinfo($filename, PATHINFO_EXTENSION));
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    private function saveReceipt(Item $item, ReceiptStorage $receiptStorage, ManagerRegistry $managerRegistry): void
    {
        $user = $this->getUser();
        $ownerId = $user instanceof User ? $user->getId() : null;
        if ($ownerId === null || ($item->getOwner() !== null && $item->getOwner()->getId() !== $ownerId)) {
            throw $this->createAccessDeniedException();
        }

        $previousFilename = $item->getReceiptFilename();
        $uploadedFile = $item->getReceiptFile();
        if ($uploadedFile instanceof \Symfony\Component\HttpFoundation\File\UploadedFile) {
            $item->setReceiptFilename($receiptStorage->store($uploadedFile, $ownerId));
        } elseif ($item->getDeleteReceipt() === true) {
            $item->setReceiptFilename(null);
        }

        $item->setReceiptFile(null)->setDeleteReceipt(false);
        $managerRegistry->getManager()->flush();

        if ($previousFilename !== null && $item->getReceiptFilename() !== $previousFilename) {
            $receiptStorage->delete($ownerId, $previousFilename);
        }
    }
}
