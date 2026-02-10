<?php

namespace App\Controller;

use App\Entity\Provider;
use App\Repository\PartRepository;
use App\Repository\ProviderRepository;
use App\Service\OrganisationService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;

class RequestController extends AbstractController
{
    protected OrganisationService $organisation;
    protected PartRepository $partRepository;
    protected ProviderRepository $providerRepository;
    protected MailerInterface $mailer;
    protected RequestStack $requestStack;
    protected Security $security;

    public function __construct(
        OrganisationService $organisation,
        PartRepository $partRepository,
        ProviderRepository $providerRepository,
        MailerInterface $mailer,
        RequestStack $requestStack,
        Security $security
    ) {
        $this->organisation = $organisation;
        $this->partRepository = $partRepository;
        $this->providerRepository = $providerRepository;
        $this->mailer = $mailer;
        $this->requestStack = $requestStack;
        $this->security = $security;
    }

    #[Route('/request/{id}', name: 'app_request')]
    public function index(Provider $provider): Response
    {
        $organisation = $this->organisation->getOrganisation();

        $parts = $this->partRepository->findProviderParts($organisation, $provider);

        $startMessage = "Bonjour, \n\nMerci de me faire une offre pour les matériels ci-dessous :";
        $endMessage = "Cordialement";

        return $this->render(
            'request/index.html.twig', [
            'startMessage' => nl2br($startMessage),
            'endMessage' => nl2br($endMessage),
            'provider' => $provider,
            'parts' => $parts,
            ]
        );
    }

    #[Route('/parts-selection', name: 'quotation-parts-select', methods: ['POST'])]
    public function traiterSelection(Request $request): Response
    {
        $user = $this->getUser();
        $session = $this->requestStack->getSession();

        $providerNames = $request->request->get('provider_name', []);
        $providerIds = $request->request->get('provider_id', []);
        $providerEmails = $request->request->get('provider_email', []);
        $selectedPartIds = $request->request->get('selected_parts', []);
        $quantities = $request->request->get('quantities', []);
        $startMessage = $request->request->get('startMessage', '');
        $endMessage = $request->request->get('endMessage', '');

        // Construction du tableau de fournisseurs valides
        $providers = [];
        foreach ($providerNames as $index => $name) {
            $email = $providerEmails[$index] ?? '';
            if (!empty($email)) {
                $providers[] = [
                    'providerName' => $name,
                    'providerId' => $providerIds[$index] ?? null,
                    'providerEmail' => $email,
                ];
            }
        }

        // Si aucune pièce sélectionnée
        if (empty($selectedPartIds)) {
            $this->addFlash('error', 'Attention, vous n\'avez sélectionné aucun article.');
            return $this->redirectToRoute('app_request', ['id' => $providerIds[0] ?? null]);
        }

        // Construction du tableau de pièces
        $parts = [];
        foreach ($quantities as $partId => $quantity) {
            if (in_array($partId, $selectedPartIds)) {
                $part = $this->partRepository->findOneById($partId);
                if ($part) {
                    $parts[] = [
                        'part' => $part,
                        'quantities' => $quantity,
                    ];
                }
            }
        }

        // Envoi des emails
        foreach ($providers as $provider) {
            $emailContent = $this->renderView(
                'request/request_mail.html.twig', [
                'startMessage' => $startMessage,
                'endMessage' => $endMessage,
                'parts' => $parts,
                'provider' => $provider,
                ]
            );

            $email = (new Email())
                ->from('pierre.schmidt@gmaops.fr')
                ->to($provider['providerEmail'])
                ->addTo($user->getEmail())
                ->subject('Pièces à chiffrer')
                ->html($emailContent);

            $this->mailer->send($email);
        }

        return $this->render(
            'request/result.html.twig', [
            'user' => $user,
            'providers' => $providers,
            'parts' => $parts,
            ]
        );
    }
}
