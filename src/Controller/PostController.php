<?php

namespace App\Controller;


use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Psr\Log\LoggerInterface;
use App\Entity\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;


#[Route(path: '/posts', name: 'post')]
final class PostController extends AbstractController
{

    private EntityManagerInterface $em;

    public function __construct(EntityManagerInterface $em, LoggerInterface $logger)
    {
        $this->em = $em;
        $this->logger = $logger;

    }

    #[Route(path: '/create/{id}', name: 'user_add_post', methods: ['POST'])]
    public function addPost(Request $request, int $id): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $user = $this->em->getRepository(User::class)->findOneBy(['id' => $id]);

        if (!$user) {
            return $this->json([
                'status' => Response::HTTP_NOT_FOUND,
                'message' => 'User not found'
            ], 404);
        }
        ;

        $post = new Post();
        $post->setTitle($data['title'] ?? 'Untitled');
        $post->setContent($data['content'] ?? null);
        $post->setUser($user);

        // Persist & flush
        $this->em->persist($post);
        $this->em->flush();


        return $this->json($post);
    }

    #[Route(path: '/all', name: 'post_list', methods: ['GET'])]
    public function getAll(): JsonResponse
    {
        $post = $this->em->getRepository(Post::class)->findAll();
        $data = array_map(fn(Post $post) => [
            'id' => $post->getId(),
            'title' => $post->getTitle(),
            'content' => $post->getContent(),
            'user_name' => $post->getUser()?->getName(),
        ], $post);

        return $this->json($data);
    }

    #[Route(path: '/delete/{id}', name: 'post_delete', methods: ['DELETE'])]
    public function deletePost(int $id): JsonResponse
    {
        $post = $this->em->getRepository(Post::class)->findOneBy(['id' => $id]);

        if (!$post) {
            throw new NotFoundHttpException('No post here ... ');
        }

        $this->em->remove($post);
        $this->em->flush();

        return $this->json([
            'status' => 'success',
            'message' => 'Post deleted',
            'post_id' => $id
        ]);
    }
}
