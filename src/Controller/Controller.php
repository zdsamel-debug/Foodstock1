<?php
namespace App\Controller;

use App\Entity\{Produit, Categorie, Fournisseur};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};

class Controller extends AbstractController
{
    public function __construct(private EntityManagerInterface $em) {}

    public function index(Request $r): Response
    {
        $qb = $this->em->getRepository(Produit::class)->createQueryBuilder('p')->orderBy('p.dateExpiration', 'ASC');
        if ($nom = $r->query->get('nom')) $qb->andWhere('p.nom LIKE :n')->setParameter('n', "%$nom%");
        if ($c = $r->query->get('categorie')) $qb->andWhere('p.categorie = :c')->setParameter('c', $c);
        if ($f = $r->query->get('fournisseur')) $qb->andWhere('p.fournisseur = :f')->setParameter('f', $f);
        return $this->render('home.html.twig', ['produits' => $qb->getQuery()->getResult()] + $this->listes());
    }

    // Ajout (id = 0) et modification
    public function produit(Request $r, int $id = 0): Response
    {
        $p = $id ? $this->em->find(Produit::class, $id) : new Produit();
        if (!$p) throw $this->createNotFoundException();
        $erreur = null;
        if ($r->isMethod('POST')) {
            $this->verifier($r);
            $d = $r->request;
            $prod = new \DateTime($d->get('dateProduction'));
            $exp = new \DateTime($d->get('dateExpiration'));
            if ($exp < $prod) {
                $erreur = "La date d'expiration doit suivre la date de production.";
            } else {
                $p->setNom($d->get('nom'));
                $p->setDateProduction($prod);
                $p->setDateExpiration($exp);
                $p->setCategorie($this->em->find(Categorie::class, $d->getInt('categorie')));
                $p->setFournisseur($this->em->find(Fournisseur::class, $d->getInt('fournisseur')));
                $this->em->persist($p);
                $this->em->flush();
                return $this->redirectToRoute('app_home');
            }
        }
        return $this->render('produit.html.twig', ['p' => $p, 'erreur' => $erreur] + $this->listes());
    }

    public function supprimer(Request $r, int $id): Response
    {
        $this->verifier($r);
        if ($p = $this->em->find(Produit::class, $id)) {
            $this->em->remove($p);
            $this->em->flush();
        }
        return $this->redirectToRoute('app_home');
    }

    public function fournisseurs(Request $r): Response
    {
        if ($r->isMethod('POST')) {
            $this->verifier($r);
            $d = $r->request;
            $f = $this->em->find(Fournisseur::class, $d->getInt('id')) ?? new Fournisseur();
            $f->setNomEntreprise($d->get('nomEntreprise'));
            $f->setContactEmail($d->get('contactEmail'));
            $f->setTelephone($d->get('telephone'));
            $f->setAdresse($d->get('adresse'));
            $this->em->persist($f);
            $this->em->flush();
            return $this->redirectToRoute('app_fournisseurs');
        }
        return $this->render('fournisseurs.html.twig', $this->listes() + [
            'edit' => $this->em->find(Fournisseur::class, $r->query->getInt('id')),
        ]);
    }

    public function categories(Request $r): Response
    {
        if ($r->isMethod('POST')) {
            $this->verifier($r);
            $c = new Categorie();
            $c->setLibelle($r->request->get('libelle'));
            $this->em->persist($c);
            $this->em->flush();
            return $this->redirectToRoute('app_categories');
        }
        return $this->render('categories.html.twig', $this->listes());
    }

    public function login(\Symfony\Component\Security\Http\Authentication\AuthenticationUtils $auth): Response
    {
        return $this->render('login.html.twig', [
            'dernier' => $auth->getLastUsername(),
            'erreur' => $auth->getLastAuthenticationError(),
        ]);
    }

    private function listes(): array
    {
        return [
            'categories' => $this->em->getRepository(Categorie::class)->findAll(),
            'fournisseurs' => $this->em->getRepository(Fournisseur::class)->findAll(),
        ];
    }

    private function verifier(Request $r): void
    {
        if (!$this->isCsrfTokenValid('form', $r->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
    }
}
