<?php

declare(strict_types=1);

/*
 * This file is part of «Epigraphy of Medieval Rus» database.
 *
 * Copyright (c) National Research University Higher School of Economics
 *
 * «Epigraphy of Medieval Rus» database is free software:
 * you can redistribute it and/or modify it under the terms of the
 * GNU General Public License as published by the Free Software Foundation, version 3.
 *
 * «Epigraphy of Medieval Rus» database is distributed
 * in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even
 * the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code. If you have not received
 * a copy of the GNU General Public License along with
 * «Epigraphy of Medieval Rus» database,
 * see <http://www.gnu.org/licenses/>.
 */

namespace App\Controller\Admin;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Annotation\Route;
use Sonata\AdminBundle\Controller\CRUDController;

use App\Services\Search\FullTextSearchFactory;
use App\Services\Search\FullTextIndexQuery;
use Doctrine\DBAL\Connection;


final class TntIndexController extends CRUDController
{
    /**
     * Public function for building a TNTSearch index.
     */
    public function indexAction(FullTextSearchFactory $searchFactory, Connection $connection): Response
    {
        $indexer = $searchFactory->createIndexer();
        $indexer->query(FullTextIndexQuery::sql());
        // GROUP_CONCAT defaults to 1024 bytes, shorter than many readings.
        $previousLimit = (int) $connection->fetchOne('SELECT @@SESSION.group_concat_max_len');
        $connection->executeStatement('SET SESSION group_concat_max_len = 16777216');
        try {
            $indexer->run();
        } finally {
            $connection->executeStatement('SET SESSION group_concat_max_len = '.$previousLimit);
        }

        // $this->addFlash('sonata_flash_success', $this->trans('action.index.flash'));
        $this->addFlash('sonata_flash_success', $this->trans('Индекс перестроен'));
        return $this->redirectToRoute('sonata_admin_dashboard');
    }

}
