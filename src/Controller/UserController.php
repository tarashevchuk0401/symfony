<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Psr\Log\LoggerInterface;



#[Route(path: '/users', name: 'user_')]
final class UserController extends AbstractController
{

  private EntityManagerInterface $em;

  public function __construct(EntityManagerInterface $em, LoggerInterface $logger)
  {
    $this->em = $em;
    $this->logger = $logger;

  }

  #[Route(path: "/create", name: "create", methods: ['POST'])]
  public function create(Request $request, ValidatorInterface $validator): JsonResponse
  {
    $data = json_decode($request->getContent(), true);
    var_dump($data);

    $user = new User();
    $user->setName($data['name'] ?? null);
    $user->setEmail($data['email'] ?? null);
    $user->setNo($data['no'] ?? '');

    // Validate entity
    $errors = $validator->validate($user);

    if (count($errors) > 0) {
      $errorMessages = [];
      foreach ($errors as $error) {
        $errorMessages[$error->getPropertyPath()] = $error->getMessage();
      }
      return $this->json([
        'status' => 'error',
        'errors' => $errorMessages
      ], 400);
    }

    // Save if valid
    $this->em->persist($user);
    $this->em->flush();

    return $this->json([
      'status' => 'success',
      'id' => $user->getId()
    ]);
  }

  #[Route('/all', name: 'user_all', methods: ['GET'])]
  public function all(): JsonResponse
  {

    $users = $this->em->getRepository(User::class)->findAll();

    $data = array_map(fn(User $user) => [
      'id' => $user->getId(),
      'name' => $user->getName(),
      'email' => $user->getEmail(),
      'no' => $user->getNo(),
    ], $users);

    return $this->json($data);
  }

  #[Route('/{id}', name: 'user_by_id', methods: ['GET'])]
  public function getById(int $id): JsonResponse
  {
    $user = $this->em->getRepository(User::class)->findOneBy(['id' => $id]);
    print ($user);

    if (!$user) {
      return $this->json([
        'status' => 'error',
        'errors' => 'No user found'
      ], 400);
    }

    return $this->json($user);
  }

  #[Route('/update/{id}', name: 'user', methods: ['PATCH'])]
  public function updateUser(Request $request, int $id): JsonResponse
  {
    $user = $this->em->getRepository(User::class)->findOneBy(['id' => $id]);

    if (!$user) {
      return $this->json([
        'status' => 'error',
        'errors' => 'No user found'
      ], 400);
    }

    $newName = json_decode($request->getContent(), true);

    $user->setName($newName['name']);


    $this->em->persist($user);
    $this->em->flush();


    return $this->json([
      'status' => 'success',
      'id' => $user->getId()
    ]);
  }

}
