<?php

namespace App\Controller;

use App\Entity\Part;
use App\Entity\Machine;
use App\Repository\PartRepository;
use App\Service\ExcelExportService;
use App\Service\OrganisationService;
use App\Repository\MachineRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ExportController extends AbstractController
{
    protected $partRepository;
    protected $organisation;

    public function __construct(
        OrganisationService $organisation,
        PartRepository $partRepository
    ) {
        $this->partRepository = $partRepository;
        $this->organisation = $organisation;
    }
    
    #[Route('/export/machines', name: 'export_machines')]
    public function exportMachines(
        ExcelExportService $excelExportService,
        MachineRepository $machineRepository
    ): Response {
        $user = $this->getUser();
        $organisation = $this->organisation->getOrganisation();

        $machines = $machineRepository->findBy(
            [
            'organisation' => $organisation
            ]
        );

        $data = array_map(
            fn (Machine $machine) => [
                'designation' => $machine->getDesignation(),
            ],
            $machines
        );

        $headers = [
            'designation' => 'Désignation',
        ];

        $file = $excelExportService->exportToExcel($data, $headers, $user);

        return $this->file(
            $file,
            'Export_Machines.xlsx',
            ResponseHeaderBag::DISPOSITION_ATTACHMENT
        );
    }

    #[Route('/export/parts', name: 'export_parts')]
    public function exportParts(
        ExcelExportService $excelExportService
    ): Response {
        $user = $this->getUser();
        $organisationId = $this->organisation->getOrganisation()->getId();

        $parts = $this->partRepository->findPartsByOrganisation($organisationId);
        
        $partsWithStock = array_map(
            function ($part) {
                return [
                'code' => $part->getCode(),
                'designation' => $part->getDesignation(),
                'reference' => $part->getReference(),
                'remark' => $part->getRemark(),
                'active' => $part->isActive() ? 'Oui' : 'Non',
                'steadyPrice' => $part->getSteadyPrice(),
                'place' => $part->getStock()->getPlace(),
                'qteMin' => $part->getStock()->getQteMin(),
                'qteMax' => $part->getStock()->getQteMax(),
                'qteStock' => $part->getStock()->getQteStock(),
                'approQte' => $part->getStock()->getApproQte(),
                ];
            }, $parts
        );

        $headers = [
            'code' => 'Code',
            'designation' => 'Désignation',
            'reference' => 'Référence',
            'remark' => 'REmarque',
            'active' => 'Actif',
            'steadyPrice' => 'Prix moyen',
            'place' => 'Emplacement',
            'qteMin' => 'Quantité mini',
            'qteMax' => 'Quantité maxi',
            'qteStock' => 'Quantité en stock',
            'approQte' => 'Quantité en commande',
        ];

        $file = $excelExportService->exportToExcel($partsWithStock, $headers, $user);

        return $this->file(
            $file, 'Export_Pieces.xlsx', 
            ResponseHeaderBag::DISPOSITION_ATTACHMENT
        );
    }
}
